import {execFileSync} from 'node:child_process';
import {createHash} from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
import {version} from './install.mjs';

process.chdir(fileURLToPath(new URL('.', import.meta.url)));
const tag = 'wrenderr:' + version;
const docker = (...args) => execFileSync('docker', args, {encoding:'utf8', stdio:['ignore','pipe','inherit']}).trim();
const full = process.argv.includes('--with-sources');
if (process.argv.slice(2).some(arg => arg !== '--with-sources')) throw Error('Unknown release option');
fs.mkdirSync('.work',{recursive:true});
const output = fs.mkdtempSync('.work/wrenderr-' + version + '-');
const source = path.join(output,'source');
const files = ['VERSION','LICENSE','install.mjs','INSTALLATION.md','SECURITY.md',
    'docs/configuration.md','docs/administration.md','docs/themes.md','docs/file-bin.md',
    'docs/publishing.md','docs/backups.md','docs/licensing.md'];

// Build from the exact source snapshot recipients receive. Only use the positive
// patterns in our deny-by-default Docker context and named release inputs.
const rules = fs.readFileSync('.dockerignore','utf8').trim().split(/\r?\n/);
if (rules.shift() !== '**' || rules.some(rule => !rule.startsWith('!') || rule.includes('..')))
    throw Error('Review source selection after changing .dockerignore');
const inputs = new Set([...files,'Dockerfile','.dockerignore','.gitattributes','.gitignore','release.mjs','docker/debian-source.sh']);
for (const rule of rules) {
    const matches = fs.globSync(rule.slice(1));
    if (!matches.length) throw Error('Missing source for ' + rule);
    for (const file of matches) inputs.add(file.replaceAll('\\','/'));
}
for (const file of inputs) {
    if (!fs.lstatSync(file).isFile() || fs.realpathSync(file) !== path.resolve(file))
        throw Error('Expected regular source file: ' + file);
    const dest = path.join(source,file);
    fs.mkdirSync(path.dirname(dest),{recursive:true});
    fs.copyFileSync(file,dest);
}
docker('build','-q','-t',tag,source);
const [image] = JSON.parse(docker('image','inspect',tag));
if (image.Config.Labels['org.opencontainers.image.licenses'] !== 'AGPL-3.0-only')
    throw Error('Unexpected image license');
if (image.Config.Labels['org.opencontainers.image.version'] !== version || image.Os !== 'linux')
    throw Error('Unexpected image version or platform');

const sources = [...inputs].map(file=>'source/'+file);
if (full) {
    // Use upstream source trees rather than the transpiled npm distributions.
    const {packages} = JSON.parse(fs.readFileSync(path.join(source,'package-lock.json'),'utf8'));
    fs.mkdirSync(path.join(output,'browser-source'));
    for (const [name,repo,prefix,digest] of [
        ['alpinejs','alpinejs/alpine','v','1c582f9be9de9eea80d5d33abeea83b7c0fa4231f3352f5a020ce3bb888653ae'],
        ['@vue/reactivity','vuejs/core','v','48a30060256e9240379167bbb4c5a156cdef30bd771f7dfea5dc6b083633b87f'],
        ['highlight.js','highlightjs/highlight.js','','8cb374708edf530c61c05a161b4e4efb24b6ee71751c7e188ff496e919654c21'],
        ['tailwindcss','tailwindlabs/tailwindcss','v','8bc2c1b297de1feb8910709f1a95369440d6689c26ad2cca8083e2acfbf69d36'],
    ]) {
        const v = packages['node_modules/'+name].version;
        if (name === '@vue/reactivity' && v !== packages['node_modules/@vue/shared'].version)
            throw Error('Review separate Vue source versions');
        const response = await fetch('https://codeload.github.com/'+repo+'/tar.gz/refs/tags/'+prefix+v);
        if (!response.ok) throw Error('Cannot fetch '+repo+' '+v);
        const archive = Buffer.from(await response.arrayBuffer());
        if (createHash('sha256').update(archive).digest('hex') !== digest)
            throw Error('Review source archive for '+repo+' '+v);
        const file = 'browser-source/'+repo.replace('/','-')+'-'+v+'.tar.gz';
        fs.writeFileSync(path.join(output,file),archive);
        sources.push(file);
    }
    const dir = path.resolve(output,'debian-source');
    fs.mkdirSync(dir);
    execFileSync('docker',['run','--rm','-i','--entrypoint','sh','--mount',
        'type=bind,src='+dir+',dst=/sources',image.Id],{
        input:fs.readFileSync(path.join(source,'docker/debian-source.sh')),
        stdio:['pipe','inherit','inherit'],
    });
    sources.push(...fs.readdirSync(dir).map(file=>'debian-source/'+file));
}
const tar = 'wrenderr-' + version + '.tar';
if (docker('image','inspect','--format','{{.Id}}',tag) !== image.Id) throw Error('Image tag changed during packaging');
docker('image','save','-o',path.join(output,tar),tag);
fs.mkdirSync(path.join(output,'docs'));
for (const file of files) fs.copyFileSync(path.join(source,file),path.join(output,file));
const checksums = [];
for (const file of [tar,...files,...sources.sort()]) {
    const hash = createHash('sha256');
    for await (const chunk of fs.createReadStream(path.join(output,file))) hash.update(chunk);
    checksums.push(hash.digest('hex') + '  ' + file);
}
fs.writeFileSync(path.join(output,'SHA256SUMS'),checksums.join('\n')+'\n');
console.log(output, image.Id);
