<?php

namespace App\Providers;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\Context\Context;
use OpenTelemetry\SemConv\TraceAttributes;

/**
 * Manual Database Query Tracing for Laravel Octane
 *
 * EDOT's PDO auto-instrumentation doesn't work in Octane due to
 * incompatibility with long-running workers. This provider implements
 * manual query tracing using Laravel's query event listener.
 */
class DatabaseQueryTracingProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Only trace queries when we have an active span (from middleware)
        DB::listen(function (QueryExecuted $query) {
            // Get the current context to check if there's an active span
            $scope = Context::storage()->scope();
            if (!$scope) {
                return; // No active HTTP request span, skip tracing
            }

            // Get TracerProvider from current request (set by middleware)
            // This ensures we use the SAME TracerProvider instance for all spans in this request
            $request = app('request');
            $tracerProvider = $request->attributes->get('otel.tracer_provider');

            if (!$tracerProvider) {
                return; // No TracerProvider available, skip tracing
            }

            // Get tracer from the per-request TracerProvider
            $tracer = $tracerProvider->getTracer(
                config('app.name') . '-database',
                '1.0.0'
            );

            // Create database query span as child of current active span
            $spanName = $this->getSpanName($query);
            $spanBuilder = $tracer->spanBuilder($spanName)
                ->setSpanKind(SpanKind::KIND_CLIENT)
                ->setAttribute(TraceAttributes::DB_SYSTEM, $query->connectionName)
                ->setAttribute(TraceAttributes::DB_STATEMENT, $query->sql)
                ->setAttribute('db.query.duration_ms', $query->time)
                ->setAttribute('db.connection.name', $query->connectionName);

            // Add bindings if available (be careful with sensitive data)
            if (!empty($query->bindings)) {
                $spanBuilder->setAttribute('db.query.bindings_count', count($query->bindings));
                // Only log binding types, not values (avoid logging passwords, etc.)
                $bindingTypes = array_map('gettype', $query->bindings);
                $spanBuilder->setAttribute('db.query.binding_types', implode(',', $bindingTypes));
            }

            // Start and immediately end the span (query already completed)
            // The span will automatically be a child of the current active span
            $span = $spanBuilder->startSpan();
            $span->setStatus(StatusCode::STATUS_OK);
            $span->end();
        });
    }

    /**
     * Generate span name from query SQL
     */
    protected function getSpanName(QueryExecuted $query): string
    {
        // Extract operation from SQL (SELECT, INSERT, UPDATE, DELETE, etc.)
        $sql = trim($query->sql);
        $operation = strtoupper(explode(' ', $sql)[0] ?? 'QUERY');

        // Try to extract table name
        $table = $this->extractTableName($sql, $operation);

        return $table ? "{$operation} {$table}" : $operation;
    }

    /**
     * Extract table name from SQL query
     */
    protected function extractTableName(string $sql, string $operation): ?string
    {
        $patterns = [
            'SELECT' => '/FROM\s+`?(\w+)`?/i',
            'INSERT' => '/INTO\s+`?(\w+)`?/i',
            'UPDATE' => '/UPDATE\s+`?(\w+)`?/i',
            'DELETE' => '/FROM\s+`?(\w+)`?/i',
        ];

        $pattern = $patterns[$operation] ?? null;
        if (!$pattern) {
            return null;
        }

        if (preg_match($pattern, $sql, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
