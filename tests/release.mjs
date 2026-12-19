import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import {createHash} from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import {version} from '../install.mjs';

// Run immediately after packaging, against the local build and its checkout.
const dir = path.resolve(process.argv[2]);
const read = file => fs.readFileSync(path.join(dir,file),'utf8');
const checks = new Map();
for (const line of read('SHA256SUMS').trim().split('\n')) {
    const [digest,file] = line.split('  ');
    assert.match(digest,/^[a-f0-9]{64}$/);
    assert.ok(!checks.has(file) && !file.includes('..') && !path.isAbsolute(file));
    const hash = createHash('sha256');
    for await (const chunk of fs.createReadStream(path.join(dir,file))) hash.update(chunk);
    assert.equal(hash.digest('hex'),digest,file);
    checks.set(file,digest);
}
const files = fs.readdirSync(dir,{recursive:true,withFileTypes:true})
    .filter(item=>!item.isDirectory()).map(item=>path.relative(dir,path.join(item.parentPath,item.name)).replaceAll('\\','/'));
assert.deepEqual(files.sort(),[...checks.keys(),'SHA256SUMS'].sort());
const tracked = execFileSync('git',['ls-files','app','bootstrap','config','database','docker','public','resources','routes'],{encoding:'utf8'});
for (const file of [...tracked.trim().split('\n'),'Dockerfile','.dockerignore','install.mjs','release.mjs',
    'LICENSE','composer.lock','package-lock.json','docker/asset-notices.mjs','docker/debian-source.sh']) {
    assert.equal(checks.get('source/'+file),createHash('sha256').update(fs.readFileSync(file)).digest('hex'),file);
}
assert.equal(files.filter(f=>f.startsWith('browser-source/')).length,4);
for (const line of read('debian-source/SHA256SUMS').trim().split('\n')) {
    const [digest,file] = line.split('  ');
    assert.equal(checks.get('debian-source/'+file),digest,file);
}
const tag = 'wrenderr:'+version;
const docker = (...args) => execFileSync('docker',args,{encoding:'utf8'}).trim();
const [image] = JSON.parse(docker('image','inspect',tag));
const archive = 'wrenderr-'+version+'.tar';
assert.ok(checks.has(archive));
const [index] = JSON.parse(execFileSync('tar',['-xOf',path.join(dir,archive),'manifest.json']));
assert.ok(index.RepoTags.includes(tag));
const oci = JSON.parse(execFileSync('tar',['-xOf',path.join(dir,archive),'index.json']));
assert.ok(oci.manifests.some(entry=>entry.digest===image.Id) || index.Config==='blobs/'+image.Id.replace(':','/'));
assert.equal(image.Config.Labels['org.opencontainers.image.licenses'],'AGPL-3.0-only');
const run = (entry,...args) => docker('run','--rm','--read-only','--network','none','--entrypoint',entry,image.Id,...args);
const assets = new Map();
const {packages} = JSON.parse(read('source/package-lock.json'));
for (const [name,repo,license,asset] of [
    ['alpinejs','alpinejs-alpine','LICENSE.md','alpine.js'],
    ['@vue/shared','vuejs-core','packages/shared/LICENSE','alpine.js'],
    ['@vue/reactivity','vuejs-core','packages/reactivity/LICENSE','alpine.js'],
    ['highlight.js','highlightjs-highlight.js','LICENSE','markdown.js'],
    ['tailwindcss','tailwindlabs-tailwindcss','LICENSE','style.css'],
]) {
    const v = packages['node_modules/'+name].version;
    const file = path.join(dir,'browser-source',repo+'-'+v+'.tar.gz');
    const member = repo.split('-')[1]+'-'+v+'/'+license;
    const notice = execFileSync('tar',['-xOf',file,member],{encoding:'utf8'}).trim();
    if (!assets.has(asset)) assets.set(asset,run('cat','public/assets/'+asset));
    assert.ok(notice && assets.get(asset).includes(notice) && assets.get(asset).includes(name+' '+v),name);
}
const dpkg = run('dpkg-query','-W','-f=${Package}\\t${Version}\\t${source:Package}=${source:Version}\\n');
assert.equal(dpkg,read('debian-source/packages.tsv').trim());
assert.equal(new Set(dpkg.split('\n').map(line=>line.split('\t')[2])).size,files.filter(f=>f.endsWith('.dsc')).length);
const count = run('php','-r',`
    function verify($ok,$name) { if (!$ok) throw new Exception($name); }
    $foundation = 'vendor/laravel/framework/src/Illuminate/Foundation';
    verify(!file_exists("$foundation/resources/exceptions/renderer"),'Unexpected Laravel debug renderer resources');
    foreach ([404,419,500] as $status)
        verify(is_file("$foundation/Exceptions/views/$status.blade.php"),"Missing production $status template");
    $locked = json_decode(file_get_contents('composer.lock'),true)['packages'];
    $installed = array_column(json_decode(file_get_contents('vendor/composer/installed.json'),true)['packages'],null,'name');
    foreach ($locked as $pkg) {
        $name = $pkg['name'];
        verify($installed[$name]['version'] === $pkg['version'], $name);
        verify(array_filter(glob("vendor/$name/*"), fn($p)=>preg_match('~/license(\\\\..*)?$~i',$p) && is_file($p) && filesize($p)), $name);
    }
    foreach (['vendor/composer/LICENSE','/usr/local/share/doc/php/LICENSE','/usr/local/share/doc/php/Zend/LICENSE',
        'docker/docker-library-php.LICENSE','/usr/local/lib/php/doc/PEAR/LICENSE','/usr/local/lib/php/doc/Structures_Graph/LICENSE'] as $f)
        verify(filesize($f),$f);
    verify(hash_file('sha256','/usr/src/php.tar.xz') === getenv('PHP_SHA256'),'PHP source');
    echo count($locked);
`);
console.log(checks.size,'checksums,',count,'Composer packages,',dpkg.split('\n').length,'Debian packages, PHP source and browser notices passed');
