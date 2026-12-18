import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { randomBytes } from 'node:crypto';
import { chromium } from '../.work/browser/node_modules/playwright-core/index.mjs';

export async function testWriting({origin,root,password,save,service,up}) {
    let base=origin();
    const browser=await chromium.launch({channel:'chrome',headless:true});
    try {
        const page=await browser.newPage({viewport:{width:1440,height:1024}});
        const guest=await browser.newPage({viewport:{width:375,height:812},colorScheme:'dark'});
        page.setDefaultTimeout(6000);
        guest.setDefaultTimeout(6000);
        const get=async (url,status=200,client=guest.request)=>{
            const res=await client.get(base+url,{maxRedirects:0});
            assert.equal(res.status(),status,url+' returned '+res.status());
            return res;
        };
        const visit=async url=>assert.equal((await page.goto(base+url)).status(),200,url);
        const field=name=>page.locator('[name="'+name+'"]');
        const fits=async p=>assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        const commit=async ()=>{
            await page.getByRole('button',{name:/^Save (post|page)$/}).first().click();
            const errors=await page.locator('[role=alert]').allTextContents();
            assert.equal(errors.length,0,errors.join('\n'));
            await page.getByText('Saved.',{exact:true}).waitFor();
        };
        for(const url of ['/admin/writing','/admin/media','/admin/writing/1/export']) await get(url,302);
        assert.equal((await guest.request.post(base+'/admin/writing/preview')).status(),419);
        await visit('/admin');
        await page.getByLabel('Owner password').fill(password);
        await page.keyboard.press('Enter');
        await page.getByRole('link',{name:'Writing'}).click();
        await page.getByRole('link',{name:'New post'}).click();
        await field('title').fill('An evening on the trail');
        await field('slug').fill('trail');
        await field('category').fill('Outdoors / Walks');
        await field('tags').fill('notes, travel, notes');
        const source = '## Last light\n\nA **quiet** path home.\n\n- [x] Pack a camera\n\n| Stop | Miles |\n| --- | --- |\n| Lake | 3 |\n\n```js\nconst miles = 3;\n```\n\n';
        await field('markdown').fill(source+'<script>window.testLeak=1</script>\n\n![bad](/d/once)\n\n[no](javascript:alert(1))');
        await page.locator('#preview table').waitFor();
        assert.equal(await page.locator('#preview script,#preview img,#preview a[href^=javascript]').count(),0);
        await page.locator('#preview .hljs-keyword').waitFor();
        await field('markdown').fill(source);
        await page.getByRole('button',{name:'Image',exact:true}).click();
        const gif=Buffer.from('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==','base64');
        await page.locator('#image-file').setInputFiles({name:'sky.gif',mimeType:'image/gif',buffer:gif});
        await page.locator('#image-alt').fill('The evening sky');
        await page.getByRole('button',{name:'Upload and insert'}).click();
        await page.locator('#preview img').waitFor();
        const markdown=await field('markdown').inputValue();
        const token=markdown.match(/media:([0-9a-f]{32})/)[1];
        await field('cover').selectOption(token);
        await commit();
        const id=page.url().split('/').pop();
        assert.match(await (await get('/admin/writing?category=Outdoors&tag=notes',200,page.request)).text(),/An evening on the trail/);
        assert.doesNotMatch(await (await get('/admin/writing?tag=note',200,page.request)).text(),/An evening on the trail/);
        assert.equal(await field('markdown').inputValue(),markdown);
        await page.locator('#preview img').waitFor();
        await page.screenshot({path:path.join(root,'writing.png'),fullPage:true});
        await page.setViewportSize({width:375,height:812});
        await fits(page);
        const feeds=async (status=200)=>{
            const output=[];
            for(const url of ['/blog','/rss.xml']) {
                const res=await get(url,status);
                assert.ok(!res.headers()['set-cookie']);
                output.push(await res.text());
            }
            return output;
        };
        const hidden=async ()=>{
            for(const body of await feeds()) assert.doesNotMatch(body,/An evening on the trail|remove-me|blog\/lake|blog\/trail/);
        };
        await hidden();
        await get('/blog/trail',404);
        await get('/blog/trail/media/'+token,404);
        await get('/admin/media/'+token,302);
        const exported=await get('/admin/writing/'+id+'/export',200,page.request);
        assert.equal(await exported.text(),markdown);
        const csrf=await page.locator('[name=_token]').first().inputValue();
        const removed=await page.request.post(base+'/admin/media/'+token+'/remove',{form:{_token:csrf},headers:{Accept:'application/json'}});
        assert.equal(removed.status(),422);
        await field('status').selectOption('published');
        await commit();
        await guest.goto(base+'/blog/trail');
        await guest.locator('.prose-body table').waitFor();
        await fits(guest);
        await guest.screenshot({path:path.join(root,'article.png'),fullPage:true});
        assert.ok((await (await get('/blog/trail/media/'+token)).body()).equals(gif));
        assert.equal(await guest.locator('.prose-body strong').textContent(),'quiet');
        assert.equal(await guest.locator('.prose-body img').getAttribute('alt'),'The evening sky');
        assert.equal(await guest.locator('.prose-body .hljs-keyword').count(),1);
        const firstFeed=await feeds();
        for(const body of firstFeed) assert.match(body,/blog\/trail/);
        await field('slug').fill('lake');
        await commit();
        assert.ok((await get('/blog/trail',302)).headers().location.endsWith('/blog/lake'));
        console.log('Editor, safe preview, code highlighting, cover, draft protection, export and slug history passed');

        const renamed=await feeds();
        for(const body of renamed) {
            assert.match(body,/blog\/lake/);
            assert.doesNotMatch(body,/blog\/trail/);
        }
        assert.equal(firstFeed[1].match(/<guid.*?<\/guid>/)[0],renamed[1].match(/<guid.*?<\/guid>/)[0]);
        await get('/blog/trail/media/'+token,404);
        await field('status').selectOption('password');
        await field('password').fill('entry-unique');
        await commit();
        await get('/blog/trail',404);
        await get('/blog/lake/media/'+token,404);
        await guest.goto(base+'/blog/lake');
        assert.ok(!(await guest.content()).includes('An evening on the trail'));
        await guest.getByLabel('Entry password').fill('wrong');
        await guest.getByRole('button',{name:'Read entry'}).click();
        await guest.getByRole('alert').waitFor();
        await guest.getByLabel('Entry password').fill('entry-unique');
        await guest.getByRole('button',{name:'Read entry'}).click();
        await guest.locator('.prose-body').waitFor();
        await get('/blog/lake/media/'+token);
        await hidden();
        await field('password').fill('entry-changed');
        await commit();
        await get('/blog/lake/media/'+token,404);
        await field('status').selectOption('unlisted');
        await commit();
        await hidden();
        await get('/blog/lake');
        await get('/blog/trail',404);
        assert.ok(!(await (await get('/')).text()).includes('An evening on the trail'));
        console.log('Password denial, grants, rotation, unlisted access and restricted redirects passed');

        await visit('/admin/writing');
        await page.getByText('Import Markdown',{exact:true}).click();
        await field('document').setInputFiles({name:'field-notes.md',mimeType:'text/markdown',buffer:Buffer.from(markdown)});
        await field('kind').first().selectOption('page');
        await page.getByRole('button',{name:'Import as draft'}).click();
        await page.getByText('Imported as a new draft.').waitFor();
        assert.equal(await field('markdown').inputValue(),markdown);
        assert.equal(await field('status').inputValue(),'draft');
        await field('title').fill('Field notes');
        await field('slug').fill('notes');
        await field('navigation').check();
        await field('status').selectOption('published');
        await commit();
        assert.match(await (await get('/')).text(),/href="\/pages\/notes"/);
        await field('slug').fill('field-notes');
        await commit();
        assert.ok((await get('/pages/notes',302)).headers().location.endsWith('/pages/field-notes'));
        await get('/pages/notes/media/'+token,404);
        await field('status').selectOption('unlisted');
        await commit();
        await get('/pages/notes',404);
        assert.doesNotMatch(await (await get('/')).text(),/field-notes/);
        await field('slug').fill('notes');
        await field('status').selectOption('published');
        await commit();
        await get('/pages/notes/media/'+token);
        await get('/pages/notes/media/'+'f'.repeat(32),404);
        await visit('/admin/files');
        assert.equal(await page.getByText('sky.gif').count(),0);
        await visit('/admin/media');
        await page.getByText('In use',{exact:true}).waitFor();
        await visit('/admin/appearance');
        const saveMode=async mode=>{
            await page.getByLabel('Homepage mode').selectOption(mode);
            await page.getByRole('button',{name:'Save changes'}).first().click();
            await page.getByText('Appearance saved.',{exact:false}).waitFor();
        };
        await saveMode('blog');
        assert.match(await (await get('/')).text(),/No posts yet/);
        await saveMode('coming-soon');
        await feeds(404);
        await get('/pages/notes',404);
        await get('/pages/field-notes',404);
        await get('/blog/lake/media/'+token,404);
        await page.getByLabel('Replace the homepage',{exact:false}).check();
        await saveMode('welcome');
        await feeds(503);
        await get('/pages/notes',503);
        await get('/pages/notes/media/'+token,404);
        await page.getByLabel('Replace the homepage',{exact:false}).uncheck();
        await saveMode('welcome');
        const submit = async (route,fields)=>page.request.post(base+route,{
            form:{_token:csrf,...fields},maxRedirects:0,headers:{Accept:'application/json'}
        });
        const post={kind:'post',status:'published',slug:'remove-me',title:'Remove me',markdown:'\n  indented  \n'};
        const create=await submit('/admin/writing',post);
        assert.equal(create.status(),302);
        const pathToEntry=new URL(create.headers().location).pathname;
        await visit(pathToEntry);
        assert.equal(await field('markdown').inputValue(),post.markdown);
        assert.equal((await submit(pathToEntry,{...post,revision:'0'})).status(),409);
        assert.equal((await submit('/admin/writing',{...post,slug:'trail'})).status(),422);
        await get('/blog/remove-me');
        assert.equal((await submit(pathToEntry+'/trash',{revision:'1'})).status(),302);
        await get('/blog/remove-me',404);
        await get(pathToEntry+'/export',404,page.request);
        console.log('Markdown round trip, page navigation, media isolation and maintenance passed');

        await hidden();
        for(let i=0;i<11;i++) {
            const created=await submit('/admin/writing',{...post,slug:'story-'+i,title:'Story & <'+i+'>',
                featured:i===0?'1':'0',excerpt:'A <b>plain</b> summary & more'});
            assert.equal(created.status(),302);
        }
        await visit('/admin/appearance');
        await saveMode('blog');
        for(const url of ['/','/blog']) {
            await guest.goto(base+url);
            const links=guest.locator('.feed h2 a');
            assert.equal(await links.count(),10);
            assert.equal(await links.first().textContent(),'Story & <0>');
            assert.equal(await links.nth(1).textContent(),'Story & <10>');
            await fits(guest);
            if(url==='/blog') await guest.screenshot({path:path.join(root,'feed-mobile.png')});
            await guest.getByRole('link',{name:'Next',exact:true}).click();
            assert.equal(await links.count(),1);
            assert.equal(await links.first().textContent(),'Story & <1>');
        }
        await get('/blog?page=3',404);
        await page.setViewportSize({width:1200,height:900});
        await visit('/blog');
        await fits(page);
        await page.screenshot({path:path.join(root,'feed.png')});
        const rss=await get('/rss.xml');
        assert.match(rss.headers()['content-type'],/application\/rss\+xml/);
        const items=await page.evaluate(xml=>Array.from(new DOMParser().parseFromString(xml,'application/xml')
            .querySelectorAll('rss channel item'),item=>['title','link','description'].map(key=>item.querySelector(key).textContent)),await rss.text());
        assert.equal(items.length,11);
        assert.deepEqual(items[0],['Story & <10>','https://example.org/blog/story-10','A &lt;b&gt;plain&lt;/b&gt; summary &amp; more']);
        for(let i=11;i<21;i++) {
            assert.equal((await submit('/admin/writing',{...post,slug:'story-'+i,title:'Story '+i})).status(),302);
        }
        const latest=await (await get('/rss.xml')).text();
        assert.equal(latest.match(/<item>/g).length,20);
        assert.doesNotMatch(latest,/story-0</);
        for(const url of ['/blog','/rss.xml']) assert.equal((await guest.request.head(base+url)).status(),200);
        console.log('Featured pagination, mobile layout, RSS XML, stable IDs and discovery restrictions passed');

        fs.writeFileSync(path.join(root,'config/proxy.key'),randomBytes(32).toString('hex'));
        service.environment.WRENDERR_ACCESS='pangolin';
        service.environment.WRENDERR_PROXY_USER='owner';
        save(); up(); base=origin();
        await feeds();
        await get('/admin/writing',403);
        await get('/admin/media/'+token,403);
        await get('/pages/notes');
        await get('/blog/lake/media/'+token);
        console.log('Persistence and simulated proxy isolation passed');
    } finally {await browser.close();}
}
