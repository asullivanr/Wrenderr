<?php

namespace App;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class Heartbeat implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        DB::table('installation')->where('id',1)->update(['worker_at'=>time()]);
    }
}
