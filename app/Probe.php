<?php

namespace App;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class Probe implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        file_put_contents('/logs/probe.log', "processed\n", FILE_APPEND | LOCK_EX);
    }
}
