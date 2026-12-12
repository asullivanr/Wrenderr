import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import {randomBytes} from 'node:crypto';
import {chromium} from '../.work/browser/node_modules/playwright-core/index.mjs';

export async function testAppearance({origin,root,password,save,service,up}) {
    let form;
    const base = origin();
    const theme = (area,slot,template) => {
        const dir = path.join(root,'themes',area,'sample');
        fs.mkdirSync(dir,{recursive:true});
        fs.writeFileSync(path.join(dir,slot+'.twig'),template);
    };
    theme('public','hero','<h1>Public {{ title }}</h1><p>{{ message }}</p>');
    theme('admin','heading','<h1>Private {{ title }}</h1>');
    theme('admin','footer','<strong>Owner footer</strong>');
    const home = async (status=200) => {
        const response = await fetch(base+'/');
        assert.equal(response.status,status);
        assert.equal(response.headers.get('set-cookie'),null);
        const html = await response.text();
        assert.ok(!html.includes('Owner footer'));
        return html;
    };
    assert.match(await home(),/Welcome/);
    assert.equal((await fetch(base+'/admin/appearance',{redirect:'manual'})).status,302);
    assert.equal((await fetch(base+'/admin/appearance',{method:'POST'})).status,419);
    const browser = await chromium.launch({channel:'chrome',headless:true});
    try {
        const owner = await browser.newPage({viewport:{width:390,height:844}});
        const visitor = await browser.newPage({viewport:{width:1200,height:800},colorScheme:'light'});
        owner.setDefaultTimeout(6000);
        visitor.setDefaultTimeout(6000);
        const field = name => owner.locator('[name="'+name+'"]');
        const submit = async (invalid=false) => {
            await owner.getByRole('button',{name:'Save changes'}).first().click();
            const errors = await owner.locator('[role=alert]').allTextContents();
            assert.equal(errors.length,invalid?1:0,errors.join(' '));
            if (!invalid) await owner.getByText('Appearance saved.',{exact:false}).waitFor();
        };
        const fits = async page => assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        await owner.goto(base+'/admin/appearance');
        await owner.getByLabel('Owner password').fill(password);
        await owner.keyboard.press('Enter');
        await owner.getByRole('link',{name:'Appearance'}).click();
        await fits(owner);
        await owner.screenshot({path:path.join(root,'editor.png'),fullPage:true});
        await field('mode').selectOption('coming-soon');
        await field('pages[coming-soon][title]').fill('Opening soon');
        await field('pages[coming-soon][message]').fill('A little corner of the web for notes and photographs.');
        await field('launch').fill('2032-04-15T10:12');
        await owner.getByText('Navigation & footer',{exact:true}).click();
        await field('navigation').fill('Bad | javascript:alert(1)');
        await submit(true);
        assert.match(await home(),/Welcome/);
        await field('navigation').fill('Journal | https://example.org/journal');
        await field('footer').fill('Field notes');
        await field('footer_links').fill('Contact | https://example.org/contact');
        await field('heading').selectOption('serif');
        await field('colors[accent]').fill('#305580');
        await submit();
        await visitor.goto(base+'/');
        await visitor.getByText('Opening soon').waitFor();
        await visitor.screenshot({path:path.join(root,'home.png')});
        await visitor.setViewportSize({width:360,height:800});
        await visitor.emulateMedia({colorScheme:'dark'});
        await fits(visitor);
        await visitor.screenshot({path:path.join(root,'dark.png'),fullPage:true});
        await visitor.getByLabel('Color scheme').selectOption('light');
        assert.equal(await visitor.locator('html').getAttribute('data-scheme'),'light');
        await visitor.reload();
        await visitor.keyboard.press('Tab');
        assert.equal(await visitor.evaluate(()=>document.activeElement.tagName),'A');
        assert.equal(await visitor.locator('html').getAttribute('data-scheme'),'light');
        await visitor.evaluate(()=>{document.documentElement.style.fontSize='200%'});
        await fits(visitor);
        assert.match(await home(),/2032-04-15/);
        assert.match(await (await fetch(base+'/palette.css')).text(),/#305580/);
        console.log('Anonymous access, owner checks, validation, countdown and palette passed');

        await owner.getByText('Themes',{exact:true}).click();
        await field('public_theme').selectOption('sample');
        await field('admin_theme').selectOption('sample');
        await field('pages[coming-soon][message]').fill('Long'.repeat(100));
        await owner.getByText('Branding & artwork',{exact:true}).click();
        const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=','base64');
        for (const role of ['logo','avatar','background','icon']) {
            await field(role).setInputFiles({name:'sample.png',mimeType:'image/png',buffer:png});
        }
        for (let i=0;i<2;i++) {
            const prefix = 'pages[coming-soon][sections]['+i+']';
            const title = field(prefix+'[title]');
            await title.locator('xpath=ancestor::details/summary').click();
            await title.fill('Panel '+i);
            await field(prefix+'[enabled]').last().check();
            await field(prefix+'[position]').selectOption(String(2-i));
        }
        await submit();
        await visitor.reload();
        await fits(visitor);
        await owner.getByRole('heading',{name:'Private Appearance'}).waitFor();
        const html = await home();
        assert.match(html,/Public Opening soon/);
        assert.match(html,/Field notes/);
        assert.match(html,/Journal/);
        assert.ok(html.indexOf('Panel 1') < html.indexOf('Panel 0') && html.includes('Panel 1'));
        const imageStatus = async role => (await fetch(base+'/branding/'+role)).status;
        assert.equal(await imageStatus('logo'),200);
        assert.equal(await imageStatus('background'),200);
        assert.equal(await imageStatus('avatar'),404);
        for (const unsafe of ['{% include "../admin/sample/footer.twig" %}','<script>unsafe</script>', '{{ app }}', '<div x-init="bad">bad</div>']) {
            theme('public','hero',unsafe);
            assert.match(await home(),/<h1>Opening soon<\/h1>/);
        }
        theme('admin','heading','{% include "../public/sample/hero.twig" %}');
        await owner.reload();
        await owner.getByRole('heading',{name:'Appearance'}).waitFor();
        for (const mode of ['blog','personal','welcome','coming-soon']) {
            await field('mode').selectOption(mode);
            await submit();
            assert.match(await home(),new RegExp({blog:'No posts yet',personal:'Review site',welcome:'Welcome','coming-soon':'Opening soon'}[mode]));
            if (mode==='personal') assert.equal(await imageStatus('avatar'),200);
        }
        console.log('Branding, sections, mode retention, Twig isolation and fallback passed');
        await owner.getByRole('checkbox',{name:/Replace the homepage/}).check();
        await field('notice').fill('Offline briefly');
        await submit();
        const maintenance = await home(503);
        assert.ok(maintenance.includes('Offline briefly') && !maintenance.includes('Opening soon') && !maintenance.includes('Journal'));
        assert.equal(await imageStatus('background'),404);
        await field('notice').fill('Still editing');
        await submit();
        assert.match(await home(503),/Still editing/);
        // Save a valid form for the authenticated upstream round trip below.
        form = await owner.locator('form.editor').evaluate(el =>
            Array.from(new FormData(el)).filter(([key,value])=>typeof value==='string' && key!=='_token'));
    } finally {
        await browser.close();
    }
    const secret = randomBytes(32).toString('hex');
    fs.writeFileSync(path.join(root,'config/proxy.key'),secret);
    service.environment.WRENDERR_ACCESS='pangolin';
    service.environment.WRENDERR_PROXY_USER='owner';
    save();
    up();
    const next=origin();
    const offline = await fetch(next+'/');
    assert.equal(offline.status,503);
    assert.match(await offline.text(),/Still editing/);
    assert.equal((await fetch(next+'/branding/logo')).status,200);
    for (const method of ['GET','POST']) {
        assert.equal((await fetch(next+'/admin/appearance',{method})).status,403);
    }
    const headers = {'Remote-User':'owner','X-Wrenderr-Proxy':secret};
    assert.equal((await fetch(next+'/admin/appearance',{headers,redirect:'manual'})).status,302);
    const request = async (route,body,status) => {
        const res = await fetch(next+'/admin/'+route,{method:body?'POST':'GET',headers,body,redirect:'manual'});
        assert.equal(res.status,status);
        const cookie = res.headers.getSetCookie().find(c=>c.startsWith('wrenderr_session='));
        if(cookie) headers.cookie = cookie.split(';')[0];
        return res.text();
    };
    const token = html=>html.match(/name="_token" value="([^"]+)"/)[1];
    const login = await request('login',null,200);
    await request('login',new URLSearchParams({_token:token(login),password}),302);
    const editor = await request('appearance',null,200);
    const body = new URLSearchParams(form);
    body.set('_token',token(editor));
    body.set('maintenance','0');
    assert.equal((await fetch(next+'/admin/appearance',{method:'POST',headers:{cookie:headers.cookie},body})).status,403);
    await request('appearance',body,302);
    const live = await fetch(next+'/');
    assert.equal(live.status,200);
    assert.match(await live.text(),/Opening soon/);
    console.log('Maintenance, owner edits, persistence and simulated upstream checks passed');
}

