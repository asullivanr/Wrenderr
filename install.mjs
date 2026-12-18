import fs from 'node:fs';
import path from 'node:path';
import { randomUUID } from 'node:crypto';
import { createInterface } from 'node:readline/promises';
import { fileURLToPath } from 'node:url';

const names = ['config', 'database', 'files', 'media', 'branding', 'trash', 'themes', 'logs', 'backups'];
export const version = fs.readFileSync(new URL('./VERSION', import.meta.url), 'utf8').trim();
if (!/^\d+\.\d+\.\d+(?:-(?:alpha|beta|rc)\.\d+)?$/.test(version)) throw Error('Invalid VERSION');
const localImage = 'wrenderr:' + version;

export function install(paths, output, port = 8080, image = undefined) {
    const owner = image?.split('/')[1];
    if (image !== undefined && image !== localImage &&
        !(owner && /^[a-z0-9][a-z0-9-]*$/.test(owner) && image === 'ghcr.io/' + owner + '/' + localImage))
        throw Error('Expected ' + localImage + ' or ghcr.io/<owner>/' + localImage);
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
    const service = {
        image: image ?? localImage,
        pull_policy: 'never',
        ports: ['127.0.0.1:' + port + ':8080'],
        environment: {WRENDERR_INSTANCE: id, WRENDERR_ACCESS: 'local'},
        volumes
    };
    if (image === undefined) {
        service.build = {context: fileURLToPath(new URL('.', import.meta.url)).replaceAll('$', '$$$$')};
    }
    const parent = fs.realpathSync(path.dirname(output));
    if (names.some(name => {
        const dir = fs.realpathSync(paths[name]);
        return parent === dir || parent.startsWith(dir + path.sep);
    })) throw Error('Keep the Compose file outside the data mounts');
    const fd = fs.openSync(output, 'wx', 0o600);
    try {
        for (const name of names) {
            fs.writeFileSync(path.join(paths[name], '.wrenderr'), id + ':' + name, {flag:'wx'});
        }
        fs.writeFileSync(path.join(paths.config, '.fresh'), id, {flag:'wx'});
        fs.writeFileSync(fd, JSON.stringify({name:'wrenderr', services:{wrenderr:service}}, null, 2));
    } finally {
        fs.closeSync(fd);
    }
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
    const args = process.argv.slice(2);
    const prebuilt = args[0] === '--image';
    const image = prebuilt ? args.splice(0,2)[1] : undefined;
    if ((prebuilt && !image) || args.length > 2 || args.some(arg=>arg.startsWith('--')))
        throw Error('Usage: node install.mjs [--image TAG] [ROOT [OUTPUT]]');
    const root = path.resolve(args[0] ?? 'wrenderr-data');
    const prompt = createInterface({input:process.stdin, output:process.stdout});
    try {
        const paths = {};
        for (const name of names) {
            const dir = path.join(root, name);
            paths[name] = args[0] ? dir : (await prompt.question(name + ' [' + dir + '] ')).trim() || dir;
        }
        install(paths, args[1] ?? 'compose.yaml', 8080, image);
        console.log('Compose file created. Keep it with these mounts.');
    } finally {
        prompt.close();
    }
}




