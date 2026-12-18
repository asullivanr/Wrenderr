<?php

use App\Setup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::withoutMiddleware('web')->group(function () {
    Route::get('/', [App\Homepage::class, 'show']);
    Route::get('/blog', [App\Homepage::class, 'show']);
    Route::get('/rss.xml', [App\Feed::class, 'rss']);
    Route::get('/palette.css', [App\Homepage::class, 'palette']);
    Route::get('/branding/{role}', [App\Homepage::class, 'image']);
});

Route::get('/health', function () {
    abort_unless(DB::table('installation')->where('id', 1)->exists(), 503);
    return response('ready');
})->withoutMiddleware('web');

Route::post('/setup/backup',[App\Backups::class,'inspect'])->middleware('throttle:15,1');
Route::get('/setup', [Setup::class, 'show']);
Route::post('/setup', [Setup::class, 'store'])->middleware('throttle:15,1');
Route::match(['get','post'],'/{section}/{slug}',[App\Publication::class,'read'])
    ->where(['section'=>'blog|pages','slug'=>'[a-z0-9-]+']);
Route::get('/{section}/{slug}/media/{token}',[App\Publication::class,'read'])
    ->where(['section'=>'blog|pages','slug'=>'[a-z0-9-]+','token'=>'[a-f0-9]{32}']);
Route::get('/{action}/{code}/{member?}',[App\Delivery::class,'handle'])
    ->where(['action'=>'f|d|raw|preview','code'=>'[a-zA-Z0-9_-]{1,64}','member'=>'[0-9]+']);
Route::post('/{action}/{code}/{member?}',[App\Delivery::class,'handle'])
    ->where(['action'=>'f|d','code'=>'[a-zA-Z0-9_-]{1,64}','member'=>'[0-9]+']);


Route::prefix('admin')->group(function () {
    Route::match(['get', 'post'], '/login', [App\Admin::class, 'login']);
    Route::middleware(App\OwnerSession::class)->group(function () {
        foreach (['activity','analytics','system'] as $area) {
            Route::get('/'.$area, [App\Operations::class,'index']);
            Route::post('/'.$area, [App\Operations::class,$area==='system' ? 'releases':'retention']);
        }
        Route::get('/bin', [App\RecycleBin::class,'index']);
        Route::post('/bin', [App\RecycleBin::class,'change']);
        Route::prefix('backups')->controller(App\Backups::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'create');
            Route::post('/schedule', 'schedule');
            Route::post('/stop/{id}', 'stop')->whereNumber('id');
            Route::get('/download/{name}', 'download');
            Route::post('/inspect','inspect');
            Route::post('/restore','restore');
        });
        Route::get('/', [App\Admin::class, 'dashboard']);
        Route::prefix('writing')->controller(App\Writing::class)->group(function () {
            Route::get('/', 'index');
            Route::get('/new','edit');
            Route::post('/import','import');
            Route::post('/preview','preview');
            Route::get('/{id}','edit')->whereNumber('id');
            Route::post('/{id?}','save')->whereNumber('id');
            Route::get('/{id}/export','export')->whereNumber('id');
            Route::post('/{id}/trash','trash')->whereNumber('id');
        });
        Route::prefix('media')->controller(App\Media::class)->group(function () {
            Route::get('/','index');
            Route::post('/','upload');
            Route::get('/{token}','image')->where('token','[a-f0-9]{32}');
            Route::post('/{token}','edit')->where('token','[a-f0-9]{32}');
            Route::post('/{token}/remove','remove')->where('token','[a-f0-9]{32}');
        });
        Route::prefix('files')->controller(App\FileBin::class)->group(function () {
            Route::get('/', 'index');
            foreach (['upload','collection','scan','bulk','settings'] as $action) {
                Route::post('/'.$action, $action);
            }
            Route::get('/{id}', 'edit')->whereNumber('id');
            Route::post('/{id}', 'update')->whereNumber('id');
            Route::post('/{id}/approve', 'approve')->whereNumber('id');
            Route::post('/{id}/replace', 'replace')->whereNumber('id');
            Route::get('/{id}/{action}', 'read')->whereNumber('id')->whereIn('action',['preview','d']);
        });
        Route::get('/appearance', [App\Appearance::class, 'edit']);
        Route::post('/appearance', [App\Appearance::class, 'save']);
        Route::post('/sessions/{id}/revoke', [App\Admin::class, 'revoke'])->whereNumber('id');
        Route::post('/logout', [App\Admin::class, 'logout']);
        Route::post('/logout-all', [App\Admin::class, 'logout']);
    });
});
