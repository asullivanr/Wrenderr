import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import {randomBytes} from 'node:crypto';
import {chromium} from '../.work/browser/node_modules/playwright-core/index.mjs';

export async function testOperations({origin,root,password,save,service,up,exec,read}) {
    let base = origin(), cookie = '', csrf;
    const route = '/admin/backups';
    const request = async (url,status,data) => {
        const body = new URLSearchParams({_token:csrf,...data});
        for (const key of ['items','groups']) for (const item of data?.[key]??[]) body.append(key+'[]',item);
        const res = await fetch(base+url,{method:data?'POST':'GET',headers:{cookie,Accept:'application/json'},
            body:data?body:undefined,redirect:'manual'});
        const session = res.headers.getSetCookie().find(c=>c.startsWith('wrenderr_session='));
        if (session) cookie = session.split(';')[0];
        const html = await res.text();
        assert.equal(res.status,status,url+' '+res.status+' '+(res.status===422 ? html.slice(0,240):''));
        csrf = html.match(/name="_token" value="([^"]+)"/)?.[1] ?? csrf;
        return html;
    };
    const login = async pass => {
        await request('/admin/login',200);
        await request('/admin/login',302,{password:pass});
        return request(route,200);
    };
    const php = code => exec('php','-r',code);
    const sql = query => php("echo (new PDO('sqlite:/database/wrenderr.sqlite'))->query("+JSON.stringify(query)+")->fetchColumn();");
    const list = prefix => fs.readdirSync(path.join(root,'backups')).filter(n=>n.startsWith(prefix)&&n.endsWith('.zip'));

    const pages = ['/admin/activity','/admin/analytics','/admin/bin','/admin/system'];
    for (const url of pages) await request(url,302);
    await request('/admin/login',200);
    await request('/admin/login',401,{password:'private-test-value'});
    await login(password);
    for (const url of pages) {
        await request(url,200);
        await request(url,419,{_token:''});
    }
    const events = await request(pages[0],200);
    assert.match(events,/Sign-in failed/);
    assert.ok(!events.includes('private-test-value') && !events.includes(password));
    if (process.argv.includes('--upgrade')) {
        const archive = list('manual')[0];
        assert.match(await request(route+'/inspect',200,{archive,groups:['configuration'],preview:1}),/name="proof"/);
    }
    exec('php','artisan','wrenderr:scan');
    sql("update shares set pending=0, visibility='unlisted', alias='sample'");
    sql("insert into shares(kind,code,name,expires) values('collection','1234567890abcdef1234','Set',1)");
    sql("insert into members values(2,1)");
    sql("insert into entries(kind,title,slug,markdown,updated,status) values('post','Example','example','Example',1,'published'),('page','Private','private','Text',1,'deleted')");
    sql("insert into entry_slugs values('post','example',1)");
    for (const url of ['/','/blog','/blog/example','/raw/sample']) {
        assert.equal((await fetch(base+url,{method:'HEAD'})).status,200);
        assert.equal((await fetch(base+url)).status,200);
    }
    assert.equal(sql("select home||blog||post||downloads||bytes from analytics"),'111111');
    await request(pages[0],422,{activity_days:8});
    sql("insert into analytics(day,home) values(1,100)");
    sql("insert into activity(occurred,event) values(1,'Old event')");
    await request(pages[1],302,{analytics_days:0});
    await request(pages[0],302,{activity_days:7});
    assert.equal(sql("select count(*) from activity where occurred=1"),'0');
    assert.equal(sql("select count(*) from analytics where day=1"),'1');
    await request(pages[1],302,{analytics_days:30});
    assert.equal(sql("select count(*) from analytics where day=1"),'0');
    assert.equal(sql("select count(*) from activity where event='Collection link expired'"),'1');
    assert.doesNotMatch(await request(pages[2],200),/collection:2/);
    console.log('Access, activity, selective retention, counters and expiration passed');
    const bin = pages[2];
    const token = 'a'.repeat(32);
    fs.writeFileSync(path.join(root,'media',token),'image');
    sql("insert into media values('"+token+"','old.gif','test','image/gif',5,1,1)");
    await request('/admin/writing/1/trash',302,{revision:1});
    await request('/admin/files/bulk',302,{'ids[]':1,action:'trash'});
    await request('/raw/sample',404);
    await request('/blog/example',404);
    const files = await request(bin+'?type=file',200);
    assert.match(files,/file:1/);
    assert.doesNotMatch(files,/post:1/);
    await request(bin,302,{items:['post:1','file:1'],action:'restore'});
    assert.equal(sql('select status from entries where id=1'),'draft');
    assert.equal(sql('select visibility from shares where id=1'),'private');
    await request('/raw/sample',404);
    await request('/blog/example',404);
    await request('/admin/files/bulk',302,{'ids[]':1,action:'trash'});
    await request('/admin/files/bulk',302,{'ids[]':2,action:'trash'});
    const items = ['file:1','page:2','media:'+token,'collection:2'];
    await request(bin,422,{items,action:'delete'});
    fs.writeFileSync(path.join(root,'files/sample'),'changed');
    exec('php','artisan','wrenderr:scan');
    await request(bin,409,{items,action:'delete',confirm:1});
    assert.equal(read('files/sample'),'changed');
    fs.writeFileSync(path.join(root,'files/sample'),'sample data');
    const chrome = await chromium.launch({channel:'chrome',headless:true,args:['--no-proxy-server']});
    try {
        const page = await chrome.newPage({viewport:{width:360,height:800},colorScheme:'dark'});
        await page.goto(base+'/admin/login');
        await page.getByLabel('Owner password').fill(password);
        await page.keyboard.press('Enter');
        await page.waitForURL(base+'/admin');
        for (const url of pages) {
            assert.equal((await page.goto(base+url)).status(),200);
            assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),url);
            if (url===bin) {
                await page.getByLabel('Select this page').check();
                assert.equal(await page.locator('[data-item]:checked').count(),4);
            }
        }
    } finally { await chrome.close(); }
    await request(bin,302,{items,action:'delete',confirm:1});
    assert.equal(sql('select count(*) from expirations'),'0');
    assert.equal(sql('select count(*) from members'),'0');
    for (const file of ['files/sample','media/'+token]) assert.ok(!fs.existsSync(path.join(root,file)));
    console.log('Recycle bin, changed-file protection and mobile layout passed');

    const settings = {repository:'',channel:'pinned',pinned:'1.2.3',check_hours:24};
    await request(pages[3],422,{...settings,repository:'https://example.org'});
    await request(pages[3],422,{...settings,pinned:'latest'});
    await request(pages[3],302,settings);
    const result = php(String.raw`
        require 'vendor/autoload.php';
        $app=require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        use Illuminate\Support\Facades\Http;
        use Illuminate\Support\Facades\DB;
        DB::beginTransaction();
        $site=DB::table('installation');
        $site->update(['repository'=>'example/test']);
        Http::preventStrayRequests();
        Http::fake(['api.github.com/repos/example/test/contents/version.json'=>Http::sequence()
            ->push(['versions'=>['1.2.3'],'stable'=>'1.2.3'])->pushStatus(503)->push(['versions'=>[]])
            ->push(['versions'=>['1.0.0'],'stable'=>'1.0.0'])
            ->push(['versions'=>['1.1.0-beta.1'],'beta'=>'1.1.0-beta.1'])
            ->push(['versions'=>['1.2.0-alpha.1'],'development'=>'1.2.0-alpha.1'])]);
        App\Releases::check();
        App\Releases::check();
        echo Http::recorded()->count(),'-',(clone $site)->value('available'),'-';
        App\Releases::check(true);
        echo (int)((clone $site)->value('checked_at')>0 && (clone $site)->value('check_error') && (clone $site)->value('available')==='1.2.3');
        App\Releases::check(true);
        echo (int)str_contains((clone $site)->value('check_error'),'Invalid');
        foreach (['stable','beta','development'] as $channel) {
            $site->update(['channel'=>$channel,'pinned'=>null]);
            App\Releases::check(true);
            echo ' ',(clone $site)->value('available');
        }
        DB::rollBack();
    `);
    assert.equal(result,'1-1.2.3-11 1.0.0 1.1.0-beta.1 1.2.0-alpha.1');
    const groups = ['activity','analytics'];
    await request(route,302,{groups});
    const archive = list('manual').sort().at(-1);
    sql("update analytics set home=50");
    const plan = await request(route+'/inspect',200,{archive,groups,preview:1});
    const proof = plan.match(/name="proof" value="([a-f0-9]+)"/)[1];
    await request(route+'/restore',302,{proof,confirm:1});
    assert.equal(sql('select home from analytics'),'1');
    sql('update installation set worker_at=0,scheduler_at=0');
    exec('php','artisan','schedule:run');
    for (let n=0; n<10 && sql('select worker_at from installation')==='0'; n++) {
        await new Promise(resolve=>setTimeout(resolve,500));
    }
    up();
    base = origin();
    await login(password);
    assert.match(await request(pages[3],200),/value="1.2.3"/);
    assert.equal(sql('select scheduler_at>0 and worker_at>0 from installation'),'1');
    service.environment.WRENDERR_ACCESS = 'pangolin';
    service.environment.WRENDERR_PROXY_USER = 'owner';
    fs.writeFileSync(path.join(root,'config/proxy.key'),randomBytes(32).toString('hex'));
    save();
    up();
    base = origin();
    for (const url of pages) await request(url,403);
    console.log('Mock GitHub, archive, heartbeats, replacement and simulated proxy isolation passed');
}
