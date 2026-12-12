<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

final class SiteProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (Schema::hasTable('installation')) {
            $site = DB::table('installation')->find(1);
            $zone = getenv('WRENDERR_TIMEZONE');
            $timezone = $zone === false ? ($site->timezone ?? 'UTC') : $zone;
            config(['app.timezone' => $timezone, 'app.url' => $site->url ?? config('app.url')]);
            date_default_timezone_set($timezone);
        }
    }
}
