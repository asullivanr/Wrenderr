<?php

use App\Probe;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('wrenderr:verify', function () {
    $site = DB::table('installation')->find(1);
    if (!$site || (!$site->password_hash && !preg_match('/^[a-f0-9]{64}$/D', (string) @file_get_contents('/config/setup.token')))) {
        $this->error('Incomplete installation. Check /config/setup.token and /database.');
        return 1;
    }
    $this->info('Wrenderr ready. Timezone '.config('app.timezone'));
});

Schedule::call(function () {
    if (is_file('/config/probe.request') && unlink('/config/probe.request')) {
        Probe::dispatch();
    }
})->name('installation-probe')->everyMinute();

Schedule::call(fn () => App\OwnerSession::purge())->name('expire-owner-sessions')->hourly();

Artisan::command('wrenderr:reset-password', function () {
    if (!DB::table('installation')->find(1)->password_hash) {
        $this->error('Complete setup first.');
        return 1;
    }
    $password = $this->secret('New owner password');
    $confirmation = $this->secret('Confirm password');
    if (!is_string($password) || $password !== $confirmation || mb_strlen($password) < 12 ||
        strlen($password) > 72 || str_contains($password, "\0")) {
        $this->error('Use matching passwords of at least 12 characters and at most 72 bytes.');
        return 1;
    }
    $hash = Illuminate\Support\Facades\Hash::make($password);
    DB::transaction(function () use ($hash) {
        DB::table('installation')->where('id', 1)->update([
            'password_hash' => $hash, 'failures' => 0, 'retry_at' => 0,
        ]);
        DB::table('owner_sessions')->delete();
        App\Activity::record('Owner password reset');
    });
    $this->info('Password changed. All devices signed out.');
});


Artisan::command('wrenderr:scan {--incremental}', function () {
    if (!DB::table('installation')->find(1)->password_hash || !App\FileStore::scan($this->option('incremental'))) {
        $this->error('Scan paused. Check setup, /files and its marker.');
        return 1;
    }
    $this->info('Scan complete.');
});

Schedule::call(fn () => App\Backups::due())->name('scheduled-backups')->everyMinute()->withoutOverlapping();

Schedule::command('wrenderr:scan --incremental')->everyMinute()->when(function () {
    $site = DB::table('installation')->find(1);
    return $site->password_hash && time() >= $site->scanned_at + $site->scan_minutes * 60;
})->withoutOverlapping();

Schedule::call(function () {
    App\Activity::maintain();
    DB::table('installation')->where('id',1)->update(['scheduler_at'=>time()]);
    App\Heartbeat::dispatch();
    App\Releases::check();
})->name('operations')->everyMinute()->withoutOverlapping(5);
