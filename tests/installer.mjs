import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import {version} from '../install.mjs';

fs.mkdirSync('.work',{recursive:true});
const root = fs.mkdtempSync(path.resolve('.work/installer-'));
const output = path.join(root,'compose.yaml');
const data = path.join(root,'data');
const install = (dest,...options) => execFileSync(process.execPath,
    ['install.mjs',...options,data,dest],{stdio:'pipe'});
for (const tag of ['wrenderr:latest','wrenderr:0.9.0-alpha.1','example.org/user/wrenderr:'+version,
    'ghcr.io/user/wrenderr:'+version+'@sha256:bad']) {
    assert.throws(()=>install(output,'--image',tag),/Expected wrenderr/);
    assert.ok(!fs.existsSync(data));
}
assert.throws(()=>install(path.join(root,'absent','compose.yaml')),/ENOENT/);
assert.throws(()=>install(path.join(data,'files','compose.yaml')),/outside the data mounts/);
const tag = 'ghcr.io/example/wrenderr:'+version;
install(output,'--image',tag);
const service = JSON.parse(fs.readFileSync(output)).services.wrenderr;
assert.equal(service.image,tag);
assert.equal(service.pull_policy,'never');
assert.ok(!('build' in service));
assert.deepEqual(service.ports,['127.0.0.1:8080:8080']);
assert.equal(service.environment.WRENDERR_ACCESS,'local');
assert.equal(service.volumes.length,9);
for (const mount of service.volumes) {
    assert.equal(mount.bind.create_host_path,false);
    assert.equal(fs.readFileSync(path.join(mount.source,'.wrenderr'),'utf8'),
        service.environment.WRENDERR_INSTANCE+':'+mount.target.slice(1));
}
assert.throws(()=>install(output),/existing Compose/);
assert.throws(()=>install(path.join(root,'again.yaml')),/empty directory/);
execFileSync('docker',['compose','-f',output,'config','--quiet']);
console.log('Pinned GHCR configuration, mount markers and installer refusals passed');
