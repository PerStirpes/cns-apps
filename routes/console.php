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

// Schedule Data Toolbox jobs to run every 5 minutes
Schedule::command('toolbox:run-scheduled')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->onSuccess(function () {
        logger()->info('Data Toolbox scheduled jobs check completed');
    })
    ->onFailure(function () {
        logger()->error('Data Toolbox scheduled jobs check failed');
    });
