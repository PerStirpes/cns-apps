<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\TracerProviderInterface;
use OpenTelemetry\Contrib\Otlp\SpanExporter;
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SDK\Resource\ResourceInfo;
use OpenTelemetry\SDK\Resource\ResourceInfoFactory;
use OpenTelemetry\SDK\Trace\SpanProcessor\BatchSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use OpenTelemetry\SemConv\ResourceAttributes;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use GuzzleHttp\Client as GuzzleClient;
use Http\Adapter\Guzzle7\Client as GuzzleAdapter;
use GuzzleHttp\Psr7\HttpFactory;
use OpenTelemetry\Contrib\Otlp\OtlpHttpTransportFactory;
use OpenTelemetry\Contrib\Otlp\SpanExporterFactory;
use OpenTelemetry\Contrib\Otlp\OtlpUtil;
use OpenTelemetry\SDK\Common\Export\Http\PsrTransport;

/**
 * OpenTelemetry Service Provider
 *
 * Manually initializes the OpenTelemetry SDK with OTLP exporters for Laravel Octane.
 * This is necessary because EDOT PHP's auto-instrumentation doesn't work properly
 * in long-running Swoole worker processes.
 */
class OpenTelemetryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register TracerProvider as a singleton
        $this->app->singleton(TracerProviderInterface::class, function ($app) {
            return $this->createTracerProvider();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // NOTE: For Octane/Swoole, TracerProvider initialization happens in worker processes
        // via the SetupOpenTelemetryForWorker listener. The ServiceProvider only registers
        // the TracerProvider in the container; workers call Globals::registerInitializer()
    }

    /**
     * Create the TracerProvider with OTLP exporter.
     */
    protected function createTracerProvider(): TracerProvider
    {
        // Create resource with service information
        $resource = ResourceInfoFactory::defaultResource()->merge(
            ResourceInfo::create(
                Attributes::create([
                    ResourceAttributes::SERVICE_NAME => env('OTEL_SERVICE_NAME', config('app.name') . '-web'),
                    ResourceAttributes::SERVICE_VERSION => '1.0.0',
                    'deployment.environment' => config('app.env', 'production'), // Use string instead of constant
                ])
            )
        );

        // Create OTLP HTTP exporter
        $exporter = $this->createOtlpExporter();

        // Create batch span processor
        $spanProcessor = new BatchSpanProcessor(
            $exporter,
            \OpenTelemetry\SDK\Common\Time\ClockFactory::getDefault()
        );

        // Create and return TracerProvider
        return new TracerProvider(
            $spanProcessor,
            null, // sampler (null = use default AlwaysOnSampler)
            $resource
        );
    }

    /**
     * Create OTLP HTTP exporter.
     */
    protected function createOtlpExporter(): SpanExporter
    {
        $endpoint = env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://edot-collector-gateway:4318');
        $tracesEndpoint = rtrim($endpoint, '/') . '/v1/traces';

        // Create Guzzle HTTP client with logging
        $debugLog = fopen('php://stderr', 'w');
        $httpClient = new GuzzleAdapter(new GuzzleClient([
            'timeout' => 30,
            'connect_timeout' => 10,
            'http_errors' => false,  // Don't throw exceptions on 4xx/5xx
            'debug' => $debugLog,     // Enable debug to stderr
            'on_stats' => function ($stats) {
                logger()->info('OTLP HTTP Request', [
                    'url' => (string) $stats->getEffectiveUri(),
                    'status' => $stats->hasResponse() ? $stats->getResponse()->getStatusCode() : 'no_response',
                    'time' => $stats->getTransferTime(),
                ]);
            },
        ]));

        // Create PSR-7 factories
        $httpFactory = new HttpFactory();

        // Create PSR transport with explicit configuration
        $transport = new PsrTransport(
            $httpClient,
            $httpFactory,
            $httpFactory,
            $tracesEndpoint,
            'application/x-protobuf',
            [],    // headers
            [],    // compression (empty = no compression)
            100,   // retryDelay (milliseconds)
            3      // maxRetries
        );

        logger()->info('Created OTLP HTTP transport', [
            'endpoint' => $tracesEndpoint,
            'transport_class' => get_class($transport),
        ]);

        // Create and return SpanExporter with the transport
        return new SpanExporter($transport);
    }

    /**
     * Check if running under Octane.
     */
    protected function isOctane(): bool
    {
        return isset($_SERVER['LARAVEL_OCTANE']) ||
               class_exists('Laravel\Octane\Octane');
    }
}
