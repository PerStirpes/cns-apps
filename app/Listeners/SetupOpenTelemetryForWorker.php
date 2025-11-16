<?php

namespace App\Listeners;

use Laravel\Octane\Events\WorkerStarting;

class SetupOpenTelemetryForWorker
{
    /**
     * Handle the worker starting event.
     * This ensures OTEL environment variables are available in each Swoole worker process.
     */
    public function handle(WorkerStarting $event): void
    {
        // Set OpenTelemetry environment variables for this worker process
        $otelVars = [
            'OTEL_SERVICE_NAME' => config('app.name', 'cns-apps') . '-web',
            'OTEL_EXPORTER_OTLP_ENDPOINT' => env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://edot-collector-gateway:4318'),
            'OTEL_EXPORTER_OTLP_PROTOCOL' => env('OTEL_EXPORTER_OTLP_PROTOCOL', 'http/protobuf'),
            'OTEL_EXPORTER_OTLP_INSECURE' => env('OTEL_EXPORTER_OTLP_INSECURE', 'true'),
            'OTEL_PHP_AUTOLOAD_ENABLED' => env('OTEL_PHP_AUTOLOAD_ENABLED', 'true'),
            'ELASTIC_OTEL_ENABLED' => env('ELASTIC_OTEL_ENABLED', 'true'),
            'ELASTIC_OTEL_LOG_LEVEL' => env('ELASTIC_OTEL_LOG_LEVEL', 'INFO'),
            'ELASTIC_OTEL_OPAMP_ENDPOINT' => env('ELASTIC_OTEL_OPAMP_ENDPOINT'),
            'ELASTIC_OTEL_OPAMP_HEADERS' => env('ELASTIC_OTEL_OPAMP_HEADERS'),
        ];

        foreach ($otelVars as $key => $value) {
            if ($value !== null) {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }

        // Log that we've set up OTEL for this worker
        logger()->info('OpenTelemetry configured for Octane worker', [
            'worker_id' => $event->workerId ?? 'unknown',
            'otel_endpoint' => $otelVars['OTEL_EXPORTER_OTLP_ENDPOINT'],
        ]);
    }
}
