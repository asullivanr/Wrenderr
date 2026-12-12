import assert from 'node:assert/strict';
import {randomBytes} from 'node:crypto';
import {spawnSync} from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

export async function testAdmin({origin, project, file, root, password, service, save, up, exec, compose}) {
    let base = origin();
    function browser(agent, headers = {}) {
        let cookie = '', csrf;
        return async (route, status, data, extra = headers) => {
            const response = await fetch(base+'/admin'+route, {
                headers: {cookie, 'User-Agent':agent, ...extra},
                redirect:'manual', method:data ? 'POST':'GET',
                body:data && new URLSearchParams({_token:csrf,...data})
            });
            const html = await response.text();
            assert.equal(response.status,status,agent+' '+route+' status '+response.status);
            if (status === 302 && service.environment.WRENDERR_ACCESS === 'pangolin') {
                assert.ok(response.headers.get('location').startsWith('https://'));
            }
            if (status === 302) assert.equal(new URL(response.headers.get('location'),base).host,new URL(base).host);
            if (status === 302) assert.equal(new URL(response.headers.get('location'),base).pathname,
                route === '/login' || route.startsWith('/sessions/') ? '/admin':'/admin/login');
            const cookies = response.headers.getSetCookie();
            const session = cookies.find(c=>c.startsWith('wrenderr_session='));
            if (session) {
                assert.match(session,/HttpOnly/i);
                assert.match(session,/expires=/i);
                if (service.environment.WRENDERR_ACCESS === 'pangolin') assert.match(session,/; secure/i);
                cookie = session.split(';')[0];
            }
            csrf = html.match(/name="_token" value="([^"]+)"/)?.[1] ?? csrf;
            return html;
        };
    }
    const login = async (client, pass=password) => {
        await client('/login',200);
        await client('/login',302,{password:pass});
        const page = await client('',200);
        assert.match(page,/Review site/);
        return page;
    };
    const a = browser('Laptop'), b = browser('Tablet');
    await a('',302);
    await a('/login',200);
    await a('/logout-all',302,{});
    await a('/login',419,{_token:'',password});
    await a('/login',401,{password:'wrong'});
    await login(a);
    await login(b);
    const page = await a('',200);
    assert.match(page,/Tablet/);
    const revoke = page.match(/action="\/admin(\/sessions\/\d+\/revoke)"/)[1];
    await a(revoke,419,{_token:''});
    await b('',200);
    await a(revoke,302,{});
    await b('',302);
    await a('',200);
    await login(b);
    await a('/logout',302,{});
    await a('',302);
    await b('',200);
    await login(a);
    await b('/logout-all',302,{});
    await b('',302);
    await a('',302);
    console.log('CSRF, device list, selective revocation and both logout modes passed');

    await login(a);
    service.environment.WRENDERR_IDLE_MINUTES = '5';
    service.environment.WRENDERR_MAX_MINUTES = '60';
    save();
    up();
    base = origin();
    await a('',200);
    for (const [column,age] of [['seen',301],['started',3601]]) {
        exec('php','-r',`(new PDO("sqlite:/database/wrenderr.sqlite"))->exec("UPDATE owner_sessions SET ${column} = ${column} - ${age}");`);
        await a('',302);
        await login(a);
    }
    console.log('Persistent cookie, replacement and both expiration limits passed');
    await b('/login',200);
    for (let i=1;i<=5;i++) await b('/login',i===5?429:401,{password:'wrong'});
    await b('/login',429,{password});
    const next = randomBytes(20).toString('hex');
    const reset = spawnSync('docker',['compose','-p',project,'-f',file,'exec','-T','wrenderr','php','artisan','wrenderr:reset-password'],
        {encoding:'utf8',input:next+'\n'+next+'\n',timeout:15000});
    assert.ok(reset.status===0 && reset.stdout.includes('Password changed') && !reset.stdout.includes(next));
    await a('',302);
    await b('/login',401,{password});
    await login(b,next);
    console.log('Lockout, local reset, prior password and session invalidation passed');

    const secret = randomBytes(32).toString('hex');
    fs.writeFileSync(path.join(root,'config/proxy.key'),secret);
    service.environment.WRENDERR_ACCESS = 'pangolin';
    service.environment.WRENDERR_PROXY_USER = 'review-owner';
    save();
    up();
    base = origin();
    const proxy = {'Remote-User':'review-owner','X-Wrenderr-Proxy':secret};
    const c = browser('Proxy',proxy);
    await b('',403);
    await c('/login',403,null,{'Remote-User':'review-owner'});
    await c('/login',403,null,{...proxy,'Remote-User':'other'});
    await c('/login',403,null,{...proxy,'X-Wrenderr-Proxy':'wrong'});
    await c('',302);
    await login(c,next);
    await c('',403,null,{});
    await c('/logout-all',403,{},{});
    await c('',200);
    await c('/logout-all',302,{});
    const logs=compose('logs');
    for (const value of [password,next,secret]) assert.ok(!logs.includes(value));
    console.log('Simulated Pangolin identity and proxy key enforcement passed');
}
