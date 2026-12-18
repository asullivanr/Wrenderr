import assert from 'node:assert/strict';
import {version} from '../install.mjs';
import {randomBytes} from 'node:crypto';
import {chromium} from '../.work/browser/node_modules/playwright-core/index.mjs';

export async function rehearse({read,up,exec}) {
    const browser = await chromium.launch({channel:'chrome',args:['--no-proxy-server']});
    try {
        const baseURL = 'http://127.0.0.1:8080';
        const page = await browser.newPage({baseURL,viewport:{width:320,height:740},hasTouch:true,
            isMobile:true,colorScheme:'light',reducedMotion:'reduce'});
        page.setDefaultTimeout(8000);
        const failures = [];
        await page.addInitScript({path:'.work/browser/node_modules/axe-core/axe.min.js'});
        async function check(url,skip=false) {
            assert.equal((await page.goto(url)).status(),200,url);
            assert.equal(await page.evaluate(()=>innerWidth),page.viewportSize().width,url);
            if (skip) {
                await page.keyboard.press('Tab');
                assert.ok(await page.locator('.skip-link:focus-visible').isVisible(),url);
                await page.keyboard.press('Enter');
                assert.equal(await page.locator('main:focus').count(),1,url);
            }
            const issues = await page.evaluate(async ()=>{
                document.querySelectorAll('details').forEach(el=>el.open=true);
                const result = await axe.run({runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa']}});
                const errors = result.violations.map(v=>[v.id,v.nodes.map(n=>n.target)]);
                if (document.documentElement.scrollWidth > innerWidth)
                    errors.push(['overflow',[...document.querySelectorAll('body *')].filter(e=>e.getBoundingClientRect().right>innerWidth).slice(0,4).map(e=>e.tagName+'.'+e.className)]);
                return errors;
            });
            if (issues.length) failures.push([url,await page.evaluate(()=>innerWidth),issues]);
        }
        const password = randomBytes(18).toString('hex');
        await check('/setup');
        const form = page.locator('form[action="/setup"]');
        for (const [field,value] of Object.entries({setup_token:read('config/setup.token'),site_name:'Review site',
            url:baseURL,password,password_confirmation:password})) await form.locator('[name='+field+']').fill(value);
        await form.locator('select[name=homepage]').selectOption('welcome');
        await form.getByRole('button',{name:'Create site'}).tap();
        await page.getByText('Setup complete',{exact:true}).waitFor();
        assert.equal((await page.goto('/setup')).status(),404);
        await check('/admin/login');
        await page.keyboard.press('Tab');
        await page.keyboard.insertText(password);
        await page.keyboard.press('Enter');
        await page.getByRole('heading',{name:'Dashboard'}).waitFor();
        for (const [width,height,colorScheme] of [[320,740,'light'],[390,844,'dark'],[812,375,'dark']]) {
            await page.setViewportSize({width,height});
            await page.emulateMedia({colorScheme});
            for (const url of ['/','/blog','/admin','/admin/writing','/admin/writing/new','/admin/media',
                '/admin/files','/admin/appearance','/admin/backups','/admin/bin','/admin/activity','/admin/analytics','/admin/system'])
                await check(url,true);
            await page.getByRole('link',{name:'Dashboard'}).tap();
            await page.getByRole('heading',{name:'Dashboard'}).waitFor();
        }
        up();
        exec('php','artisan','wrenderr:verify');
        await page.goto('/admin/system');
        await page.getByText(version,{exact:true}).first().waitFor();
        assert.equal(failures.length,0,JSON.stringify(failures));
        console.log('Fresh setup, keyboard access, axe, mobile layouts and replacement passed');
    } finally {
        await browser.close();
    }
}
