<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule example command to run hourly
Schedule::command('app:collect-data')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground()
    ->onSuccess(function () {
        logger()->info('Scheduled job completed successfully');
    })
    ->onFailure(function () {
        logger()->error('Scheduled job failed');
    });
