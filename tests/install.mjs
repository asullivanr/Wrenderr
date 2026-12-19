import assert from 'node:assert/strict';
import { randomBytes } from 'node:crypto';
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { setTimeout as sleep } from 'node:timers/promises';
import { DatabaseSync } from 'node:sqlite';
import { version } from '../install.mjs';

fs.mkdirSync('.work', {recursive:true});
const root = fs.mkdtempSync(path.resolve('.work/review-'));
const file = path.join(root, 'compose.yaml');
const read = name => fs.readFileSync(path.join(root, name), 'utf8');
const project = 'wrenderr-' + randomBytes(5).toString('hex');
function run(command, args, failure) {
    const result = spawnSync(command, args, {encoding:'utf8', timeout:180000});
    if (result.error) throw result.error;
    const output = result.stdout + result.stderr;
    if (failure) {
        assert.notEqual(result.status, 0);
        assert.match(output, failure);
    } else if (result.status !== 0) throw Error(output.slice(-1800));
    return result.stdout.trim();
}
const compose = (...args) => run('docker', ['compose','-p',project,'-f',file,...args]);
const exec = (...args) => compose('exec','-T','wrenderr',...args);
const up = () => compose('up','--no-build','--force-recreate','--wait','--wait-timeout','40');
const down = () => compose('down');
async function until(check, seconds) {
    for (let i=0; i<seconds; i++) {
        if (check()) return;
        await sleep(1000);
    }
    throw Error('Timeout waiting for ' + check);
}

const prebuilt = process.argv.includes('--prebuilt');
run(process.execPath, ['install.mjs',...(prebuilt ? ['--image','wrenderr:'+version] : []),root,file]);
const config = JSON.parse(read('compose.yaml'));
const service = config.services.wrenderr;
assert.equal(service.image,'wrenderr:'+version);
assert.equal(service.pull_policy,'never');
assert.equal('build' in service,!prebuilt);
const noBuild = prebuilt || process.argv.includes('--no-build');
const previous = process.argv.includes('--from-08') ? '0.8.0-alpha.1' : '0.9.0-alpha.1';
const rehearsal = process.argv.includes('--rehearsal');
if (!rehearsal) service.ports = ['127.0.0.1::8080'];
const save = () => fs.writeFileSync(file, JSON.stringify(config));
save();
assert.equal(service.volumes.length,9);
assert.equal(new Set(service.volumes.map(v=>v.source)).size,9);
console.log('Disposable mounts', root);
async function review() {
try {
    if (rehearsal) {
        compose('up',noBuild?'--no-build':'--build','--wait');
        compose('ps');
        const {rehearse} = await import('./rehearsal.mjs');
        await rehearse({read,up,exec});
        return;
    }
    if (!noBuild) compose('build');
    const image = service.image;
    if (process.argv.includes('--upgrade')) {
        service.image = process.argv.includes('--operations') ? 'wrenderr:'+previous
            : process.argv.includes('--backups') ? 'wrenderr:0.6.0-alpha.1'
            : process.argv.includes('--writing') ? 'wrenderr:0.5.0-alpha.1'
            : process.argv.includes('--files') ? 'wrenderr:0.3.0-alpha.1'
            : process.argv.includes('--appearance') ? 'wrenderr:0.2.0-alpha.1' : 'wrenderr:0.1.0-alpha.1';
        save();
    }
    up();
    const origin = () => 'http://' + compose('port','wrenderr','8080');
    const base = origin();
    assert.equal(await (await fetch(base+'/health')).text(),'ready');
    const form = await fetch(base+'/setup');
    const html = await form.text();
    assert.equal(form.status,200);
    for (const asset of ['style.css','alpine.js']) assert.equal((await fetch(base+'/assets/'+asset)).status,200);
    for (const url of ['/config/app.key','/database/wrenderr.sqlite','/storage/sample','/admin']) {
        assert.equal((await fetch(base+url)).status,404);
    }
    const key = read('config/app.key');
    const secret = read('config/setup.token');
    assert.ok(!html.includes(secret) && !html.includes(key));
    const other = await fetch(base+'/setup');
    const otherCookie = other.headers.getSetCookie().map(c=>c.split(';')[0]).join('; ');
    const otherCsrf = (await other.text()).match(/name="_token" value="([^"]+)"/)[1];
    const password = randomBytes(18).toString('hex');
    const cookie = form.headers.getSetCookie().map(c=>c.split(';')[0]).join('; ');
    const fields = {
        _token: html.match(/name="_token" value="([^"]+)"/)[1],
        setup_token:secret, site_name:'Review site',url:'https://example.org',
        password, password_confirmation:password, timezone:'Asia/Tokyo',homepage:'welcome'
    };
    const post = (changes, session = cookie) => fetch(base+'/setup', {
        method:'POST', headers:{cookie:session,Accept:'application/json'},
        body:new URLSearchParams({...fields,...changes}), redirect:'manual'
    });
    assert.equal((await post({_token:''})).status,419);
    assert.equal((await post({setup_token:'wrong'})).status,403);
    assert.equal((await post({homepage:'invalid',timezone:'invalid',password:'short'})).status,422);
    const success = await post({});
    assert.equal(success.status,200);
    assert.match(await success.text(),/Setup complete/);
    assert.ok(!fs.existsSync(path.join(root,'config/setup.token')));
    assert.equal((await fetch(base+'/setup')).status,404);
    assert.equal((await post({_token:otherCsrf,site_name:'Changed'},otherCookie)).status,404);
    console.log('Setup protection, validation, completion and lock passed');
    fs.writeFileSync(path.join(root,'files/sample'),'sample data');
    const snapshot = path.join(root,'offline');
    const mounts = service.volumes.map(v=>v.target.slice(1));
    if (service.image !== image) {
        if (process.argv.includes('--operations')) {
            exec('php','-r',String.raw`require 'vendor/autoload.php'; $app=require 'bootstrap/app.php';
                $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                App\BackupArchive::create(['configuration'],'manual');`);
            down();
            for (const name of [...mounts,'compose.yaml']) {
                fs.cpSync(path.join(root,name),path.join(snapshot,name),{recursive:true});
            }
        }
        service.image = image;
        save();
        up();
        assert.ok(key === read('config/app.key'));
        assert.equal(read('files/sample'),'sample data');
        assert.equal((await fetch(origin()+'/setup')).status,404);
        console.log('Image migration preserved installation');
    }
    // Exercise the real exception handler without exposing a test route.
    const errorCheck = exec('php','-r',String.raw`
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $handler = $app->make(Illuminate\Contracts\Debug\ExceptionHandler::class);
        $response = $handler->render(Illuminate\Http\Request::create('/'), new RuntimeException('private-test-detail'));
        $html = $response->getContent();
        if ($app->hasDebugModeEnabled() || $response->getStatusCode() !== 500 ||
            !str_contains($html, 'Server Error') || str_contains($html, 'private-test-detail')) exit(1);
        echo 'Production error handling passed';
    `);
    console.log(errorCheck);
    if (process.argv.includes('--operations')) {
        const {testOperations} = await import('./operations.mjs');
        await testOperations({origin,root,password,save,service,up,exec,read});
        if (fs.existsSync(snapshot)) {
            down();
            for (const name of [...mounts,'compose.yaml']) {
                const dest = path.join(root,name);
                fs.renameSync(dest,dest+'.upgraded');
                fs.cpSync(path.join(snapshot,name),dest,{recursive:true});
            }
            up();
            const restored = origin();
            assert.ok(key === read('config/app.key'));
            assert.equal(read('files/sample'),'sample data');
            assert.equal((await fetch(restored+'/setup')).status,404);
            const login = await fetch(restored+'/admin/login');
            const csrf = (await login.text()).match(/name="_token" value="([^"]+)"/)[1];
            const auth = await fetch(restored+'/admin/login',{method:'POST',redirect:'manual',
                headers:{cookie:login.headers.getSetCookie().map(c=>c.split(';')[0]).join('; ')},
                body:new URLSearchParams({_token:csrf,password})});
            assert.equal(auth.status,302);
            const system = await fetch(restored+'/admin/system',{
                headers:{cookie:auth.headers.getSetCookie().map(c=>c.split(';')[0]).join('; ')}});
            assert.ok((await system.text()).includes(previous));
            console.log('Offline rollback restored',previous,'sign-in, key and sample file');
        }
        return;
    }
    if (process.argv.includes('--backups')) {
        const {testBackups} = await import('./backups.mjs');
        await testBackups({origin,root,password,save,service,up,exec,down,read});
        return;
    }
    if (process.argv.includes('--writing')) {
        const {testWriting} = await import('./writing.mjs');
        await testWriting({origin,root,password,save,service,up});
        return;
    }
    if (process.argv.includes('--files')) {
        const {testFiles} = await import('./files.mjs');
        await testFiles({origin,root,password,save,service,up,exec});
        return;
    }
    if (process.argv.includes('--appearance')) {
        const {testAppearance} = await import('./appearance.mjs');
        await testAppearance({origin,root,password,save,service,up});
        return;
    }
    if (process.argv.includes('--browser')) {
        const {testBrowser} = await import('./browser.mjs');
        await testBrowser(origin(), root, password);
        return;
    }
    if (process.argv.includes('--admin')) {
        const {testAdmin} = await import('./admin.mjs');
        await testAdmin({origin, project, file, root, password, service, save, up, exec, compose});
        return;
    }
    fs.writeFileSync(path.join(root,'config/probe.request'),'');
    await until(()=>fs.existsSync(path.join(root,'logs/probe.log')),85);
    exec('php','artisan','schedule:run');
    await sleep(2500);
    assert.equal(read('logs/probe.log'),'processed\n');
    console.log('Scheduled probe processed once');
    const id = compose('ps','-q','wrenderr');
    const health = () => run('docker',['inspect','-f','{{.State.Health.Status}}',id]);
    const signal = sig => exec('sh','-c','for f in /proc/[0-9]*/comm; do if [ "$(cat "$f" 2>/dev/null)" = nginx ]; then pid=${f%/comm}; kill -'+sig+' "${pid##*/}"; fi; done');
    try {
        signal('STOP');
        await until(()=>health()==='unhealthy',35);
    } finally { signal('CONT'); }
    await until(()=>health()==='healthy',20);
    console.log('Web outage detected and recovered');
    service.environment.WRENDERR_TIMEZONE = 'Europe/Paris';
    save();
    up();
    assert.notEqual(compose('ps','-q','wrenderr'),id);
    assert.match(exec('php','artisan','wrenderr:verify'),/Europe\/Paris/);
    delete service.environment.WRENDERR_TIMEZONE;
    save();
    up();
    assert.match(exec('php','artisan','wrenderr:verify'),/Asia\/Tokyo/);
    assert.equal((await fetch(origin()+'/setup')).status,404);
    assert.ok(key === read('config/app.key'));
    assert.equal(read('files/sample'),'sample data');
    const logs = compose('logs');
    for (const value of [secret,key,password]) assert.ok(!logs.includes(value));
    down();
    const db = new DatabaseSync(path.join(root,'database/wrenderr.sqlite'),{readOnly:true});
    const rows = db.prepare('SELECT * FROM installation').all();
    assert.equal(rows.length,1);
    for (const field of ['site_name','url','homepage','timezone']) assert.equal(rows[0][field],fields[field]);
    assert.ok(rows[0].password_hash.startsWith('$2y$'));
    assert.equal(db.prepare('SELECT count(*) n FROM jobs').get().n,0);
    db.close();
    console.log('Replacement, stored preferences, key, file and override removal passed');

    const fail = pattern => {
        save();
        run('docker',['compose','-p',project,'-f',file,'run','--rm','--no-deps','wrenderr'],pattern);
    };
    const backup = service.volumes.pop();
    fail(/incorrect \/backups mount/);
    service.volumes.push({...backup, source:service.volumes[2].source});
    fail(/incorrect \/backups mount/);
    service.volumes.pop();
    service.volumes.push(backup);
    backup.read_only = true;
    fail(/Cannot write \/backups/);
    delete backup.read_only;
    service.environment.WRENDERR_TIMEZONE = 'Invalid';
    fail(/Invalid WRENDERR_TIMEZONE/);
    delete service.environment.WRENDERR_TIMEZONE;
    fs.writeFileSync(path.join(root,'config/app.key'),'base64:'+randomBytes(32).toString('base64'));
    fail(/mismatched application key/);
    fs.writeFileSync(path.join(root,'config/app.key'),key);
    for (const name of ['config/app.key','database/wrenderr.sqlite']) {
        const original = path.join(root,name);
        fs.renameSync(original,original+'.held');
        fail(/Missing or inaccessible/);
        assert.ok(!fs.existsSync(original));
        fs.renameSync(original+'.held',original);
    }
    assert.ok(key === read('config/app.key'));
    up();
    assert.equal((await fetch(origin()+'/setup')).status,404);
    console.log('Failed starts preserved installation, recovery passed');
} finally {
    down();
}

}
await review();



