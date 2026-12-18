import {execFileSync} from 'node:child_process';
import {createHash} from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
import {version} from './install.mjs';

process.chdir(fileURLToPath(new URL('.', import.meta.url)));
const tag = 'wrenderr:' + version;
const docker = (...args) => execFileSync('docker', args, {encoding:'utf8', stdio:['ignore','pipe','inherit']}).trim();
docker('build','-q','-t',tag,'.');
const [image] = JSON.parse(docker('image','inspect',tag));
if (image.Config.Labels['org.opencontainers.image.version'] !== version || image.Os !== 'linux')
    throw Error('Unexpected image version or platform');

// Export only the tagged image and an explicit list of public installation files.
fs.mkdirSync('.work',{recursive:true});
const output = fs.mkdtempSync('.work/wrenderr-' + version + '-' + image.Architecture + '-');
const tar = 'wrenderr-' + version + '.tar';
docker('image','save','-o',path.join(output,tar),tag);
const files = ['VERSION','install.mjs','INSTALLATION.md','SECURITY.md',
    'docs/configuration.md','docs/administration.md','docs/themes.md','docs/file-bin.md',
    'docs/publishing.md','docs/backups.md','docs/licensing.md'];
fs.mkdirSync(path.join(output,'docs'));
for (const file of files) fs.copyFileSync(file,path.join(output,file));
const checksums = [];
for (const file of [tar,...files]) {
    const hash = createHash('sha256');
    for await (const chunk of fs.createReadStream(path.join(output,file))) hash.update(chunk);
    checksums.push(hash.digest('hex') + '  ' + file);
}
fs.writeFileSync(path.join(output,'SHA256SUMS'),checksums.join('\n')+'\n');
console.log(output, image.Id);
