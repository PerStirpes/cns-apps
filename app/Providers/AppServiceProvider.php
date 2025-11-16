<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Octane\Events\WorkerStarting;
use App\Listeners\SetupOpenTelemetryForWorker;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;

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

        // DISABLED: Manual database tracing breaks EDOT auto-instrumentation
        // Let EDOT handle database query instrumentation automatically
        // $this->addDatabaseQueryTracing();
    }

    /**
     * Add OpenTelemetry tracing for database queries.
     * This creates child spans for each SQL query under the parent HTTP request span.
     */
    protected function addDatabaseQueryTracing(): void
    {
        DB::listen(function ($query) {
            logger()->info('🔍 DB Query Listener Fired', [
                'sql' => substr($query->sql, 0, 100),
                'time' => $query->time . 'ms',
            ]);

            try {
                // Get the TracerProvider from the service container
                // This is set by the OpenTelemetryTracing middleware for each request
                if (!app()->bound('otel.tracer_provider')) {
                    logger()->warning('⚠️ No TracerProvider in container - skipping trace');
                    return;
                }

                $tracerProvider = app('otel.tracer_provider');


                logger()->info('✅ TracerProvider found - creating child span');

                $tracer = $tracerProvider->getTracer(
                    config('app.name', 'laravel') . '-database',
                    '1.0.0'
                );

                // Create a database query span name
                $table = $this->extractTableFromSql($query->sql);
                $operation = $this->extractOperationFromSql($query->sql);
                $spanName = "DB {$query->connectionName}: {$operation} {$table}";

                // Create and immediately complete the span
                $span = $tracer
                    ->spanBuilder($spanName)
                    ->setSpanKind(SpanKind::KIND_CLIENT)
                    ->setAttribute('db.system', $this->getDbSystem($query->connectionName))
                    ->setAttribute('db.name', $query->connectionName)
                    ->setAttribute('db.statement', $query->sql)
                    ->setAttribute('db.operation', $operation)
                    ->setAttribute('db.sql.table', $table)
                    ->setAttribute('db.query.duration_ms', $query->time)
                    ->startSpan();

                // Add bindings as attributes if present
                if (!empty($query->bindings)) {
                    $span->setAttribute('db.bindings.count', count($query->bindings));
                    // Note: Don't log actual binding values in production for security
                    // $span->setAttribute('db.bindings', json_encode($query->bindings));
                }

                // Set status based on query duration (slow query detection)
                if ($query->time > 1000) { // > 1 second
                    $span->setStatus(StatusCode::STATUS_ERROR, 'Slow query detected');
                    $span->setAttribute('db.slow_query', true);
                } else {
                    $span->setStatus(StatusCode::STATUS_OK);
                }

                // End the span immediately (it's already complete)
                $span->end();

                logger()->info('✅ Child span created and ended successfully');

            } catch (\Throwable $e) {
                // Silently fail - don't break the application if tracing fails
                logger()->error('❌ Database tracing failed', [
                    'error' => $e->getMessage(),
                    'query' => substr($query->sql, 0, 100),
                ]);
            }
        });
    }

    /**
     * Extract the primary table name from SQL query.
     */
    protected function extractTableFromSql(string $sql): string
    {
        // Match FROM, INTO, UPDATE, or JOIN table names
        if (preg_match('/\b(?:from|into|update|join)\s+[`"]?(\w+)[`"]?/i', $sql, $matches)) {
            return $matches[1];
        }

        return 'unknown';
    }

    /**
     * Extract the SQL operation type (SELECT, INSERT, UPDATE, DELETE, etc.).
     */
    protected function extractOperationFromSql(string $sql): string
    {
        if (preg_match('/^\s*(\w+)/i', $sql, $matches)) {
            return strtoupper($matches[1]);
        }

        return 'QUERY';
    }

    /**
     * Get the database system type based on connection name.
     */
    protected function getDbSystem(string $connectionName): string
    {
        $config = config("database.connections.{$connectionName}");

        if (!$config) {
            return 'unknown';
        }

        $driver = $config['driver'] ?? 'unknown';

        // Map Laravel drivers to OpenTelemetry db.system values
        $systemMap = [
            'mysql' => 'mysql',
            'pgsql' => 'postgresql',
            'postgres' => 'postgresql',
            'sqlite' => 'sqlite',
            'sqlsrv' => 'mssql',
            'mongodb' => 'mongodb',
        ];

        return $systemMap[$driver] ?? $driver;
    }
}
