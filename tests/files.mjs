import fs from 'node:fs';
import path from 'node:path';
import assert from 'node:assert/strict';
import {randomBytes} from 'node:crypto';
import {chromium} from '../.work/browser/node_modules/playwright-core/index.mjs';

export async function testFiles({origin,root,password,save,service,up,exec}) {
    let base=origin();
    // Two one-pixel frames with a black/white global palette.
    const gif=Buffer.from('47494638396101000100800000000000ffffff'+
        '21f904000a0000002c0000000001000100000202440100'+
        '21f904000a0000002c00000000010001000002024c01003b','hex');
    const disk = name=>path.join(root,'files',name);
    const browser=await chromium.launch({channel:'chrome',headless:true});
    try {
        const page=await browser.newPage({viewport:{width:1200,height:900}});
        page.setDefaultTimeout(6000);
        const request=page.request;
        const anon=await browser.newContext();
        const get=async (url,status=200,client=anon.request)=>{
            const response=await client.get(base+url,{maxRedirects:0});
            assert.equal(response.status(),status,url+' got '+response.status());
            return response;
        };
        await get('/admin/files',302);
        await page.goto(base+'/admin');
        await page.getByLabel('Owner password').fill(password);
        await page.keyboard.press('Enter');
        await page.getByRole('link',{name:'File-bin',exact:true}).click();
        assert.equal((await get('/admin/files',200,request)).status(),200);
        const token=await page.locator('input[name=_token]').first().inputValue();
        const uploadButton=page.getByRole('button',{name:'Upload',exact:true});
        const submitUpload=async ()=>{
            await Promise.all([page.waitForEvent('load'),uploadButton.click()]);
        };
        await page.locator('#upload input[type=file]').setInputFiles([
            {name:'one.txt',mimeType:'text/plain',buffer:Buffer.from('one')},
            {name:'two.txt',mimeType:'text/plain',buffer:Buffer.from('two')}
        ]);
        await submitUpload();
        for(const name of ['one.txt','two.txt']) assert.ok(fs.existsSync(disk(name)));
        for (const action of ['drop','paste']) {
            await page.evaluate(action=>{
                const data=new DataTransfer();
                data.items.add(new File(['example'],action+'.txt',{type:'text/plain'}));
                if(action==='drop') document.querySelector('#drop').dispatchEvent(new DragEvent('drop',{dataTransfer:data}));
                else document.dispatchEvent(new ClipboardEvent('paste',{clipboardData:data}));
            },action);
            await submitUpload();
            assert.ok(fs.existsSync(disk(action+'.txt')));
        }
        console.log('Chrome multiple selection, drop and clipboard events passed');
        const post=async (route,data,status=302,multi=false)=>{
            const response=await request.post(base+'/admin/files/'+route,{
                maxRedirects:0, headers:{Accept:'application/json'},
                [multi?'multipart':'form']:{_token:token,...data}
            });
            if (response.status()!==status) {
                throw Error(route+' returned '+response.status()+' '+(response.status()===422?await response.text():''));
            }
            return response;
        };
        const send=async (name,content,folder='')=>{
            const res=await post('upload',{'files[]':{name,mimeType:'application/octet-stream',buffer:content},folder,delivery:'preview'},201,true);
            return (await res.json()).ids[0];
        };
        const [id,second]=await Promise.all([send('test.gif',gif),send('test.gif',gif)]);
        assert.ok(fs.existsSync(disk('test (2).gif')));
        const third=await send('test.gif',gif,'Gallery');
        assert.ok(fs.existsSync(disk('Gallery/test.gif')));
        await post('upload',{'files[]':{name:'escape.png',mimeType:'image/png',buffer:gif},folder:'../config',delivery:'details'},422,true);
        await post('settings',{scan_minutes:'1',expiry_minutes:'10'});
        exec('php','artisan','schedule:run');
        assert.match(await (await get('/admin/files?filter=pending',200,request)).text(),/sample/);
        await post('settings',{scan_minutes:'5',expiry_minutes:'0'});
        await post('scan',{});
        await page.reload();
        await page.screenshot({path:path.join(root,'bin.png'),fullPage:true});
        await page.setViewportSize({width:375,height:812});
        assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        const edit=async (id,alias,changes={},status=302)=>post(String(id),{
            name:alias+'.gif',alias,delivery:'preview',visibility:'unlisted',override:'inherit',duration:'keep',
            notes:'Internal detail',cap:'',...changes
        },status);
        await edit(id,'picture',{visibility:'private'});
        const denied=async key=>{
            for (const route of ['f','preview','raw','d']) await get('/'+route+'/'+key,404);
        };
        const markdown='{{file:picture}} {{file:once}} {{file:locked}} {{file:gallery}}\n\n`{{file:literal}}`';
        const write=async (suffix,fields)=>request.post(base+'/admin/writing'+suffix,{
            form:{_token:token,markdown,...fields},maxRedirects:0
        });
        assert.equal((await write('',{kind:'post',status:'published',title:'Cards',slug:'cards'})).status(),302);
        const cards=async ()=> (await (await get('/blog/cards')).text()).split('class="prose-body">')[1].split('</div>')[0];
        const unavailable=await cards();
        assert.match(unavailable,/File unavailable/);
        assert.match(unavailable,/<code>\{\{file:literal\}\}<\/code>/);
        assert.doesNotMatch(unavailable,/picture|Internal detail/);
        await denied('picture');
        await get('/admin/files/'+id+'/preview',200,request);
        await edit(id,'picture',{folder:'../config'},422);
        await edit(id,'picture');
        await page.goto(base+'/admin/files/'+id);
        await page.getByLabel('Share link',{exact:true}).waitFor();
        assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        await page.screenshot({path:path.join(root,'edit.png'),fullPage:true});
        const details=await (await get('/f/picture')).text();
        assert.ok(details.includes('/preview/picture') && !details.includes('Internal detail'));
        assert.ok(gif.equals(await (await get('/preview/picture')).body()));
        const preview=await (await write('/preview',{})).json();
        assert.match(preview.html,/href="\/f\/picture"/);
        assert.match(await cards(),/picture\.gif/);
        await edit(id,'picture',{cap:'2'});
        await get('/preview/picture',404);
        assert.equal((await anon.request.head(base+'/d/picture')).status(),200);
        await get('/f/picture');
        await get('/raw/picture');
        await get('/d/picture');
        await denied('picture');
        console.log('Concurrent uploads, conflict rename, folders, private access, preview and caps passed');

        await edit(second,'once',{cap:'1'});
        for(let n=0;n<2;n++) assert.match(await cards(),/href="\/f\/once"/);
        const once=await (await get('/f/once')).text();
        const csrf=once.match(/name="_token" value="([^"]+)"/)[1];
        for(const route of ['d','raw','preview']) await get('/'+route+'/once',404);
        const responses=await Promise.all([1,2].map(()=>anon.request.post(base+'/d/once',{form:{_token:csrf}})));
        assert.deepEqual(responses.map(r=>r.status()).sort(),[200,404]);
        await denied('once');
        await edit(third,'locked',{visibility:'password',password:'review-pass'});
        const locked=await cards();
        assert.match(locked,/Unlock password-protected file/);
        assert.doesNotMatch(locked,/locked\.gif|once/);
        await get('/raw/locked',404);
        const prompt=await (await get('/f/locked')).text();
        assert.ok(!prompt.includes('locked.gif'));
        const unlock=async pass=>anon.request.post(base+'/f/locked',{form:{password:pass,_token:prompt.match(/name="_token" value="([^"]+)"/)[1]},maxRedirects:0});
        assert.equal((await unlock('wrong')).status(),403);
        assert.equal((await unlock('review-pass')).status(),302);
        await get('/preview/locked');
        await edit(third,'locked',{visibility:'password',password:'changed-pass'});
        await get('/d/locked',404);
        await edit(third,'locked',{visibility:'disabled'});
        await denied('locked');
        assert.doesNotMatch(await cards(),/locked/);
        await edit(third,'locked',{duration:'custom',until:'2001-01-01T01:00'});
        await denied('locked');
        console.log('Single-use race, password grants, rotation, disabling and expiry passed');

        assert.doesNotMatch(await cards(),/locked/);
        const created=await post('collection',{name:'Pictures'});
        const group=Number(created.headers().location.split('/').pop());
        await edit(group,'gallery',{'members[]':id,name:'Pictures',cap:'1'});
        assert.ok(!(await (await get('/f/gallery')).text()).includes('picture.gif'));
        await denied('gallery/'+id);
        await edit(id,'picture');
        assert.ok((await (await get('/f/gallery')).text()).includes('picture.gif'));
        await get('/raw/gallery/'+id,404);
        const nested=await (await get('/f/gallery/'+id)).text();
        const claim=await anon.request.post(base+'/d/gallery/'+id,{form:{_token:nested.match(/name="_token" value="([^"]+)"/)[1]}});
        assert.equal(claim.status(),200);
        await denied('gallery/'+id);
        await get('/f/gallery',404);
        await post(id+'/replace',{replacement:{name:'new.txt',mimeType:'text/plain',buffer:Buffer.from('<b>new version</b>')}},302,true);
        assert.match(await cards(),/18 bytes/);
        assert.doesNotMatch(await cards(),/gallery/);
        console.log('Live file cards, preview, locked metadata, denial, quotas and replacement passed');
        assert.equal(await (await get('/d/picture')).text(),'<b>new version</b>');
        assert.ok((await get('/raw/picture')).headers()['content-type'].startsWith('text/plain'));
        await get('/preview/picture',404);
        console.log('Collection and member enforcement, replacement and inert raw text passed');

        fs.writeFileSync(disk('external.txt'),'private');
        await post('scan',{});
        const importLink=page.getByRole('link',{name:/external\.txt/});
        await page.goto(base+'/admin/files?filter=pending');
        const external=Number((await importLink.getAttribute('href')).split('/').pop());
        assert.ok(external>0);
        await edit(external,'external',{},409);
        await post(external+'/approve',{});
        await edit(external,'external',{name:'external.txt'});
        fs.renameSync(disk('external.txt'),disk('moved.txt'));
        await post('scan',{});
        assert.equal(await (await get('/d/external')).text(),'private');
        fs.renameSync(disk('moved.txt'),path.join(root,'held.txt'));
        await post('scan',{});
        await denied('external');
        fs.renameSync(path.join(root,'held.txt'),disk('moved.txt'));
        await post('scan',{});
        assert.equal(await (await get('/d/external')).text(),'private');
        fs.writeFileSync(disk('moved.txt'),'changed');
        await get('/d/external',404);
        await post('scan',{});
        await denied('external');
        fs.renameSync(disk('.wrenderr'),disk('.held'));
        try {
            await post('scan',{});
            await get('/d/picture',404);
        } finally {fs.renameSync(disk('.held'),disk('.wrenderr'));}
        await post('scan',{});
        await get('/d/picture');
        console.log('Scan review, move detection, changed content and marker loss passed');

        await page.goto(base+'/admin/appearance');
        await page.getByLabel('Homepage mode').selectOption('coming-soon');
        await page.getByLabel('Disable shares during coming soon').check();
        await page.getByRole('button',{name:'Save changes'}).first().click();
        await page.getByText('Appearance saved.',{exact:false}).waitFor();
        await denied('picture');
        await edit(id,'picture',{override:'soon'});
        await get('/d/picture');
        await page.getByLabel('Disable shares during maintenance').check();
        await page.getByLabel('Replace the homepage',{exact:false}).check();
        await page.getByRole('button',{name:'Save changes'}).first().click();
        await page.getByText('Appearance saved.',{exact:false}).waitFor();
        await denied('picture');
        await edit(id,'picture',{override:'both'});
        await get('/d/picture');
        await post('bulk',{'ids[]':id,action:'trash'});
        await denied('picture');
        await edit(third,'locked',{override:'both',duration:'0'});
        const key=randomBytes(32).toString('hex');
        fs.writeFileSync(path.join(root,'config/proxy.key'),key);
        service.environment.WRENDERR_ACCESS='pangolin';
        service.environment.WRENDERR_PROXY_USER='owner';
        save(); up(); base=origin();
        await get('/admin/files',403);
        await get('/d/locked');
        await denied('picture');
        await denied('once');
        console.log('Mode controls, trash, persistence and simulated proxy isolation passed');
    } finally {await browser.close();}
}

