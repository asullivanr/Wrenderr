import fs from 'node:fs';
import path from 'node:path';
import { randomUUID } from 'node:crypto';
import { createInterface } from 'node:readline/promises';
import { fileURLToPath } from 'node:url';

const names = ['config', 'database', 'files', 'media', 'branding', 'trash', 'themes', 'logs', 'backups'];

export function install(paths, output, port = 8080) {
    if (fs.existsSync(output)) throw Error('Keep the existing Compose file or choose another output.');
    const id = randomUUID();
    const volumes = names.map(name => {
        const dir = paths[name];
        fs.mkdirSync(dir, {recursive: true, mode: 0o700});
        const source = fs.realpathSync(dir);
        if (fs.readdirSync(source).length) throw Error(name + ' requires an empty directory for fresh setup');
        return {type: 'bind', source: source.replaceAll('$', '$$$$'), target: '/' + name, bind: {create_host_path: false}};
    });
    for (const {source} of volumes) {
        if (volumes.some(v => v.source !== source && v.source.startsWith(source + path.sep)) ||
            volumes.filter(v => v.source === source).length > 1) throw Error('Choose separate, non-nested paths');
    }
    for (const name of names) {
        fs.writeFileSync(path.join(paths[name], '.wrenderr'), id + ':' + name, {flag:'wx'});
    }
    fs.writeFileSync(path.join(paths.config, '.fresh'), id, {flag:'wx'});
    const service = {
        image: 'wrenderr:0.9.0-alpha.1',
        build: {context: fileURLToPath(new URL('.', import.meta.url)).replaceAll('$', '$$$$')},
        pull_policy: 'never',
        ports: ['127.0.0.1:' + port + ':8080'],
        environment: {WRENDERR_INSTANCE: id, WRENDERR_ACCESS: 'local'},
        volumes
    };
    fs.writeFileSync(output, JSON.stringify({name:'wrenderr', services:{wrenderr:service}}, null, 2), {flag:'wx'});
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
    const root = path.resolve(process.argv[2] ?? 'wrenderr-data');
    const prompt = createInterface({input:process.stdin, output:process.stdout});
    try {
        const paths = {};
        for (const name of names) {
            const dir = path.join(root, name);
            paths[name] = process.argv[2] ? dir : (await prompt.question(name + ' [' + dir + '] ')).trim() || dir;
        }
        install(paths, process.argv[3] ?? 'compose.yaml');
        console.log('Compose file created. Keep it with these mounts.');
    } finally {
        prompt.close();
    }
}




