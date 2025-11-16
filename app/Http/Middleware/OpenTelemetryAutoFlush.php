<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use OpenTelemetry\API\Globals;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * OpenTelemetry Auto-Instrumentation Flush Middleware
 *
 * This middleware does NOT manually create spans.
 * It relies on EDOT PHP auto-instrumentation to create spans automatically,
 * and just adds forceFlush() to export them (working around Swoole's long-running process issue).
 *
 * Theory:
 * - EDOT PHP auto-instrumentation hooks ARE registered
 * - Auto-instrumentation IS creating spans
 * - Spans just never export because shutdown handlers don't run in Swoole
 * - Solution: Just call forceFlush() after each request
 *
 * This is a "zero-code" solution - let auto-instrumentation do its thing,
 * we just fix the export problem.
 */
class OpenTelemetryAutoFlush
{
    /**
     * Handle an incoming request.
     *
     * We do NOT create any spans manually.
     * We just let the request process normally and flush traces at the end.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            // Process the request normally
            // Auto-instrumentation should create spans automatically
            $response = $next($request);

            return $response;

        } finally {
            // CRITICAL: Force flush traces created by auto-instrumentation
            // Without this, traces stay in memory forever in long-running Swoole workers
            try {
                $tracerProvider = Globals::tracerProvider();

                if (method_exists($tracerProvider, 'forceFlush')) {
                    $result = $tracerProvider->forceFlush();

                    // Optional: Log flush result for debugging
                    if (config('app.debug')) {
                        logger()->debug('OpenTelemetry forceFlush called', [
                            'result' => $result,
                            'path' => $request->path(),
                        ]);
                    }
                }
            } catch (Throwable $e) {
                // Don't fail the request if flush fails
                logger()->error('Failed to flush OpenTelemetry traces', [
                    'error' => $e->getMessage(),
                    'path' => $request->path(),
                ]);
            }
        }
    }
}
