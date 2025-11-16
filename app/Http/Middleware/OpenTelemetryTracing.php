<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Manual OpenTelemetry Instrumentation Middleware
 *
 * This middleware provides manual tracing for Laravel Octane/Swoole applications
 * where auto-instrumentation doesn't work due to worker process initialization timing.
 *
 * Key Features:
 * - Creates a server span for each HTTP request
 * - Captures HTTP method, URL, status code, and timing
 * - Records exceptions with stack traces
 * - Calls forceFlush() to ensure traces export in long-running processes
 *
 * @see https://www.elastic.co/docs/reference/opentelemetry/edot-sdks/php
 */
class OpenTelemetryTracing
{
    /**
     * Handle an incoming request and create an OpenTelemetry span.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip tracing for health check endpoints to reduce noise
        if ($this->shouldSkipTracing($request)) {
            return $next($request);
        }

        // Create per-request TracerProvider with OTLP exporter
        // EDOT auto-instrumentation doesn't work in Octane, so we use manual tracing
        // Swoole context storage (set in worker init) prevents context leakage
        $tracerProvider = $this->createTracerProvider();

        // Store TracerProvider in request attributes so database listener can access it
        // This ensures all spans in this request use the same TracerProvider/exporter
        $request->attributes->set('otel.tracer_provider', $tracerProvider);

        $tracer = $tracerProvider->getTracer(
            config('app.name', 'laravel') . '-web',
            '1.0.0',
            'https://opentelemetry.io/schemas/1.30.0'
        );

        // Create span name from HTTP method and route
        $spanName = $this->getSpanName($request);

        // Build and start the span as a ROOT span for Elastic APM transaction recognition
        // Using Context::getRoot() ensures this span has no parent and will be treated as a transaction
        $spanBuilder = $tracer
            ->spanBuilder($spanName)
            ->setParent(\OpenTelemetry\Context\Context::getRoot())
            ->setSpanKind(SpanKind::KIND_SERVER)
            // HTTP attributes
            ->setAttribute('http.request.method', $request->method())
            ->setAttribute('url.full', $request->fullUrl())
            ->setAttribute('url.path', $request->path())
            ->setAttribute('url.scheme', $request->getScheme())
            ->setAttribute('server.address', $request->getHost())
            ->setAttribute('server.port', $request->getPort())
            ->setAttribute('network.protocol.version', $request->getProtocolVersion())
            ->setAttribute('user_agent.original', $request->userAgent())
            ->setAttribute('client.address', $request->ip());

        // Add route-specific attributes
        $route = $request->route();
        if ($route) {
            if ($route->getName()) {
                $spanBuilder->setAttribute('http.route.name', $route->getName());
            }
            if ($route->uri()) {
                $spanBuilder->setAttribute('http.route.pattern', '/' . $route->uri());
            }
            if ($route->getActionName()) {
                $spanBuilder->setAttribute('code.function', $route->getActionName());
            }
            // Add route parameters
            $params = $route->parameters();
            if (!empty($params)) {
                foreach ($params as $key => $value) {
                    // Only add scalar parameters (don't serialize models)
                    if (is_scalar($value)) {
                        $spanBuilder->setAttribute("http.route.param.{$key}", $value);
                    }
                }
            }
        }

        // Add query parameters
        if ($request->query()) {
            $spanBuilder->setAttribute('http.query.count', count($request->query()));
            // Optionally add specific query params (be careful with sensitive data)
            foreach ($request->query() as $key => $value) {
                if (is_scalar($value) && !in_array(strtolower($key), ['password', 'token', 'secret', 'api_key'])) {
                    $spanBuilder->setAttribute("http.query.{$key}", $value);
                }
            }
        }

        // Add request headers (selected safe headers)
        $safeHeaders = ['content-type', 'accept', 'accept-language', 'accept-encoding'];
        foreach ($safeHeaders as $header) {
            if ($request->header($header)) {
                $spanBuilder->setAttribute("http.request.header.{$header}", $request->header($header));
            }
        }

        // Add Laravel-specific context
        $spanBuilder->setAttribute('laravel.app.env', app()->environment());
        $spanBuilder->setAttribute('laravel.app.name', config('app.name'));

        // Add authentication context if user is authenticated
        if (auth()->check()) {
            $spanBuilder->setAttribute('enduser.id', (string) auth()->id());
            // Optionally add user email or name (be mindful of PII)
            // $spanBuilder->setAttribute('enduser.email', auth()->user()->email);
        }

        $span = $spanBuilder->startSpan();

        // Activate the span context - this allows child spans to be created
        // When the database query listener calls Globals::tracerProvider()->getTracer(),
        // it will use this activated context as the parent
        $scope = $span->activate();

        try {
            // Process the request
            $response = $next($request);

            // Add response attributes
            $span->setAttribute('http.response.status_code', $response->getStatusCode());

            if ($response->headers->get('Content-Length')) {
                $span->setAttribute('http.response.body.size', $response->headers->get('Content-Length'));
            }

            if ($response->headers->get('Content-Type')) {
                $span->setAttribute('http.response.header.content-type', $response->headers->get('Content-Type'));
            }

            // Add response time
            if (defined('LARAVEL_START')) {
                $responseTime = (microtime(true) - LARAVEL_START) * 1000; // Convert to milliseconds
                $span->setAttribute('http.response.duration_ms', round($responseTime, 2));
            }

            // Set span status based on HTTP status code
            if ($response->getStatusCode() >= 500) {
                $span->setStatus(StatusCode::STATUS_ERROR, 'Server error');
            } elseif ($response->getStatusCode() >= 400) {
                $span->setStatus(StatusCode::STATUS_ERROR, 'Client error');
            } else {
                $span->setStatus(StatusCode::STATUS_OK);
            }

            return $response;

        } catch (Throwable $exception) {
            // Record the exception
            $span->recordException($exception, [
                'exception.escaped' => true,
            ]);
            $span->setStatus(StatusCode::STATUS_ERROR, $exception->getMessage());

            throw $exception;

        } finally {
            // Always end the span and detach scope
            $span->end();
            $scope->detach(); // CRITICAL: Prevent context leak between requests

            // CRITICAL FOR OCTANE: Force flush after each request
            // This is the pattern used by Inspector APM, Tideways, Atatus for Octane
            try {
                $tracerProvider->forceFlush();
            } catch (Throwable $e) {
                logger()->error('Failed to flush TracerProvider', [
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Determine if tracing should be skipped for this request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function shouldSkipTracing(Request $request): bool
    {
        // Skip health check and metrics endpoints
        $skipPaths = [
            '/health',
            '/api/health',
            '/metrics',
            '/livez',
            '/readyz',
        ];

        return in_array($request->path(), $skipPaths, true);
    }

    /**
     * Generate a meaningful span name from the request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string
     */
    protected function getSpanName(Request $request): string
    {
        $route = $request->route();

        if ($route && $route->getName()) {
            // Use route name if available
            return $request->method() . ' ' . $route->getName();
        }

        if ($route && $route->uri()) {
            // Use route URI pattern
            return $request->method() . ' /' . $route->uri();
        }

        // Fallback to request path
        return $request->method() . ' ' . $request->path();
    }

    /**
     * Create TracerProvider for this request with OTLP exporter.
     * Swoole context storage (set in worker) prevents context leakage between requests.
     */
    protected function createTracerProvider()
    {
        $resource = \OpenTelemetry\SDK\Resource\ResourceInfoFactory::defaultResource()->merge(
            \OpenTelemetry\SDK\Resource\ResourceInfo::create(
                \OpenTelemetry\SDK\Common\Attribute\Attributes::create([
                    \OpenTelemetry\SemConv\ResourceAttributes::SERVICE_NAME => env('OTEL_SERVICE_NAME', config('app.name') . '-web'),
                    \OpenTelemetry\SemConv\ResourceAttributes::SERVICE_VERSION => '1.0.0',
                    'deployment.environment' => config('app.env', 'production'),
                ])
            )
        );

        $endpoint = env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://edot-collector-gateway:4318');
        $tracesEndpoint = rtrim($endpoint, '/') . '/v1/traces';

        $httpClient = new \Http\Adapter\Guzzle7\Client(new \GuzzleHttp\Client([
            'timeout' => 30,
            'connect_timeout' => 10,
            'http_errors' => false,
        ]));

        $httpFactory = new \GuzzleHttp\Psr7\HttpFactory();
        $transport = new \OpenTelemetry\SDK\Common\Export\Http\PsrTransport(
            $httpClient,
            $httpFactory,
            $httpFactory,
            $tracesEndpoint,
            'application/x-protobuf',
            [],  // headers
            [],  // query params
            100, // retryDelay
            3    // maxRetries
        );

        $exporter = new \OpenTelemetry\Contrib\Otlp\SpanExporter($transport);
        $processor = new \OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor($exporter);

        return new \OpenTelemetry\SDK\Trace\TracerProvider($processor, null, $resource);
    }
}
