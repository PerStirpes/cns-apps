<?php

namespace App\Listeners;

use Laravel\Octane\Events\WorkerStarting;
use OpenTelemetry\Context\Context;
use OpenTelemetry\Context\ContextStorage;
use OpenTelemetry\Contrib\Context\Swoole\SwooleContextStorage;

class SetupOpenTelemetryForWorker
{
    /**
     * Handle the worker starting event.
     * Initialize OpenTelemetry SDK in each worker process.
     */
    public function handle(WorkerStarting $event): void
    {
        try {
            // CRITICAL: Set Swoole context storage to prevent context leakage
            Context::setStorage(new SwooleContextStorage(new ContextStorage()));

            logger()->info('✅ Swoole context storage configured', [
                'worker_id' => $event->workerId ?? 'unknown',
                'process_id' => getmypid(),
            ]);

            // CRITICAL: Initialize SDK autoloader to configure global TracerProvider with OTLP exporter
            // This reads env vars (OTEL_TRACES_EXPORTER, OTEL_EXPORTER_OTLP_ENDPOINT, etc.)
            // and creates the global TracerProvider with proper exporters
            if (class_exists(\OpenTelemetry\SDK\SdkAutoloader::class)) {
                \OpenTelemetry\SDK\SdkAutoloader::autoload();

                logger()->info('✅ SDK Autoloader initialized - TracerProvider configured', [
                    'worker_id' => $event->workerId ?? 'unknown',
                    'process_id' => getmypid(),
                ]);
            }
        } catch (\Throwable $e) {
            logger()->error('❌ Failed to setup OpenTelemetry for worker', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'worker_id' => $event->workerId ?? 'unknown',
            ]);
        }
    }
}
