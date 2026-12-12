import assert from 'node:assert/strict';
import path from 'node:path';
import {chromium} from '../.work/browser/node_modules/playwright-core/index.mjs';

export async function testBrowser(base, root, password) {
    const launch = () => chromium.launchPersistentContext(path.join(root,'browser'), {
        channel:'chrome', args:['--no-proxy-server'], headless:true, viewport:{width:375,height:812}, colorScheme:'dark'
    });
    let context = await launch();
    try {
        const page = await context.newPage();
        page.setDefaultTimeout(7000);
        await page.goto(base+'/admin');
        await page.getByLabel('Owner password').fill(password);
        await page.keyboard.press('Enter');
        await page.getByRole('heading',{name:'Dashboard'}).waitFor();
        assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth));
        await page.screenshot({path:path.join(root,'mobile.png'),fullPage:true});
        await context.close();
        context = await launch();
        const reopened = await context.newPage();
        reopened.setDefaultTimeout(7000);
        await reopened.setViewportSize({width:1200,height:800});
        await reopened.emulateMedia({colorScheme:'light'});
        await reopened.goto(base+'/admin');
        await reopened.getByRole('heading',{name:'Dashboard'}).waitFor();
        await reopened.screenshot({path:path.join(root,'desktop.png')});
        await reopened.getByRole('button',{name:'Log out',exact:true}).click();
        await reopened.goto(base+'/admin');
        await reopened.getByLabel('Owner password').waitFor();
        console.log('Chrome keyboard login, mobile width, browser restart and logout passed');
    } finally {
        await context.close();
    }
}


