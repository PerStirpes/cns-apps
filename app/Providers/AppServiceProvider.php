<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Octane\Events\WorkerStarting;
use App\Listeners\SetupOpenTelemetryForWorker;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register OpenTelemetry setup for Octane workers
        Event::listen(WorkerStarting::class, SetupOpenTelemetryForWorker::class);
    }
}
