<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Webhook-triggered deploys: public/deploy-hook.php only drops a flag file
// (spawning the deploy inside the web process fails on LiteSpeed — the child
// inherits the LSAPI socket and holds the client connection open until
// GitHub times out and kills the process group). The every-minute cron picks
// the flag up here and runs the deploy outside the web server entirely.
Schedule::call(function (): void {
    @file_put_contents(public_path('cron-heartbeat.txt'), date('c'));
    $flag = storage_path('framework/deploy-request');
    if (! is_file($flag)) {
        return;
    }
    @unlink($flag);
    $log = (getenv('HOME') ?: base_path()).'/deploy-hook-unilife.log';
    exec(
        'cd '.escapeshellarg(base_path())
        .' && setsid /bin/sh deploy.sh >> '.escapeshellarg($log).' 2>&1 < /dev/null &'
    );
})->everyMinute();
