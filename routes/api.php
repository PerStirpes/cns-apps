<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// OTEL Debug Endpoint
Route::get('/otel-debug', function () {
    return response()->json([
        'extension_loaded' => extension_loaded('elastic_otel'),
        'enabled' => ini_get('elastic_otel.enabled'),
        'env_via_getenv' => [
            'OTEL_SERVICE_NAME' => getenv('OTEL_SERVICE_NAME'),
            'OTEL_EXPORTER_OTLP_ENDPOINT' => getenv('OTEL_EXPORTER_OTLP_ENDPOINT'),
            'OTEL_EXPORTER_OTLP_INSECURE' => getenv('OTEL_EXPORTER_OTLP_INSECURE'),
            'ELASTIC_OTEL_ENABLED' => getenv('ELASTIC_OTEL_ENABLED'),
        ],
        'env_via_global' => [
            'OTEL_SERVICE_NAME' => $_ENV['OTEL_SERVICE_NAME'] ?? 'not set',
            'OTEL_EXPORTER_OTLP_ENDPOINT' => $_ENV['OTEL_EXPORTER_OTLP_ENDPOINT'] ?? 'not set',
        ],
    ]);
});

// OTEL Tracer Test Endpoint - Tests if manual tracing works
Route::get('/otel-tracer-test', function () {
    $results = [
        'test_timestamp' => now()->toIso8601String(),
        'test_id' => uniqid('test-', true),
        'errors' => [],
    ];

    try {
        // Test 1: Check if OpenTelemetry API classes exist
        $results['classes_exist'] = [
            'Globals' => class_exists('OpenTelemetry\API\Globals'),
            'SpanKind' => class_exists('OpenTelemetry\API\Trace\SpanKind'),
            'StatusCode' => class_exists('OpenTelemetry\API\Trace\StatusCode'),
            'TraceAttributes' => class_exists('OpenTelemetry\SemConv\TraceAttributes'),
        ];

        // Test 2: Try to get the TracerProvider
        $tracerProvider = \OpenTelemetry\API\Globals::tracerProvider();
        $results['tracer_provider'] = [
            'obtained' => true,
            'class' => get_class($tracerProvider),
        ];

        // Test 3: Try to get a Tracer instance
        $tracer = $tracerProvider->getTracer(
            'manual-test-tracer',
            '1.0.0',
            'https://opentelemetry.io/schemas/1.30.0'
        );
        $results['tracer'] = [
            'obtained' => true,
            'class' => get_class($tracer),
        ];

        // Test 4: Try to create and start a span
        $spanBuilder = $tracer->spanBuilder('manual-test-span');
        $results['span_builder'] = [
            'created' => true,
            'class' => get_class($spanBuilder),
        ];

        // Create the span with attributes
        $span = $spanBuilder
            ->setSpanKind(\OpenTelemetry\API\Trace\SpanKind::KIND_SERVER)
            ->setAttribute('test.type', 'manual_instrumentation_test')
            ->setAttribute('test.id', $results['test_id'])
            ->setAttribute('test.endpoint', '/api/otel-tracer-test')
            ->setAttribute('test.timestamp', $results['test_timestamp'])
            ->setAttribute('http.method', 'GET')
            ->setAttribute('http.route', '/api/otel-tracer-test')
            ->startSpan();

        $results['span'] = [
            'created' => true,
            'class' => get_class($span),
        ];

        // Activate the span context
        $scope = $span->activate();
        $results['scope'] = [
            'activated' => true,
        ];

        // Simulate some work
        usleep(50000); // 50ms

        // Add more attributes during execution
        $span->setAttribute('test.work_completed', true);
        $span->setAttribute('test.execution_time_ms', 50);

        // Add an event to the span
        $span->addEvent('test_event', [
            'event.name' => 'Manual trace test event',
            'event.timestamp' => microtime(true),
        ]);

        // Successfully complete the span
        $span->setStatus(\OpenTelemetry\API\Trace\StatusCode::STATUS_OK);
        $span->end();
        $scope->detach();

        $results['span_completed'] = true;

        // CRITICAL: Force export of traces in Swoole/Octane
        // The SDK registers shutdown handlers, but in long-running processes they never trigger
        // We need to manually force flush the spans
        try {
            // Try to force flush the tracer provider
            if (method_exists($tracerProvider, 'forceFlush')) {
                $flushed = $tracerProvider->forceFlush();
                $results['force_flush'] = [
                    'attempted' => true,
                    'result' => $flushed,
                ];
            } else {
                $results['force_flush'] = [
                    'attempted' => false,
                    'reason' => 'forceFlush method not available',
                ];
            }
        } catch (\Throwable $e) {
            $results['force_flush'] = [
                'attempted' => true,
                'error' => $e->getMessage(),
            ];
        }

        $results['success'] = true;
        $results['message'] = 'Manual tracing test completed successfully. Check Elastic APM for a span with test.id: ' . $results['test_id'];

    } catch (\Throwable $e) {
        $results['success'] = false;
        $results['error'] = [
            'message' => $e->getMessage(),
            'class' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => explode("\n", $e->getTraceAsString()),
        ];
    }

    return response()->json($results, $results['success'] ? 200 : 500);
});

// Test Auto-Instrumentation Status
Route::get('/otel-auto-test', function () {
    $results = [
        'test_id' => uniqid('auto-test-', true),
        'timestamp' => now()->toIso8601String(),
    ];

    try {
        // Check if auto-instrumentation classes are loaded
        $results['auto_instrumentation'] = [
            'laravel_instrumentation_exists' => class_exists('OpenTelemetry\Contrib\Instrumentation\Laravel\LaravelInstrumentation'),
            'hooks_exist' => function_exists('OpenTelemetry\Instrumentation\hook'),
        ];

        // Get the tracer provider
        $tracerProvider = \OpenTelemetry\API\Globals::tracerProvider();
        $results['tracer_provider_class'] = get_class($tracerProvider);

        // Check if it has registered span processors
        if (method_exists($tracerProvider, 'getSpanProcessors')) {
            $results['has_span_processors_method'] = true;
        }

        // Try to flush and see if there are any spans to export
        $flushResult = $tracerProvider->forceFlush();
        $results['force_flush'] = [
            'available' => true,
            'result' => $flushResult,
        ];

        // Do some operations that SHOULD be auto-instrumented
        // Database query
        try {
            \Illuminate\Support\Facades\DB::connection('pgsql')->select('SELECT 1 as test');
            $results['test_operations']['database_query'] = 'executed';
        } catch (\Exception $e) {
            $results['test_operations']['database_query'] = 'error: ' . $e->getMessage();
        }

        // Cache operation
        try {
            \Illuminate\Support\Facades\Cache::put('otel_test_key', 'test_value', 60);
            $results['test_operations']['cache_put'] = 'executed';
        } catch (\Exception $e) {
            $results['test_operations']['cache_put'] = 'error: ' . $e->getMessage();
        }

        // Force flush after operations
        $flushResult2 = $tracerProvider->forceFlush();
        $results['force_flush_after_operations'] = [
            'result' => $flushResult2,
        ];

        $results['success'] = true;
        $results['message'] = 'Auto-instrumentation test completed. Check collector logs for traces.';

    } catch (\Throwable $e) {
        $results['success'] = false;
        $results['error'] = [
            'message' => $e->getMessage(),
            'class' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ];
    }

    return response()->json($results);
});

// Health Check Endpoint
Route::get('/health', function () {
    $health = [
        'status' => 'healthy',
        'timestamp' => now()->toIso8601String(),
        'services' => [
            'app' => 'ok',
        ],
    ];

    // Check PostgreSQL Connection
    try {
        DB::connection('pgsql')->getPdo();
        $health['services']['postgresql'] = 'ok';
    } catch (\Exception $e) {
        $health['services']['postgresql'] = 'error: ' . $e->getMessage();
        $health['status'] = 'degraded';
    }

    // Check MongoDB Connection
    try {
        DB::connection('mongodb')->getPdo();
        $health['services']['mongodb'] = 'ok';
    } catch (\Exception $e) {
        $health['services']['mongodb'] = 'error: ' . $e->getMessage();
        $health['status'] = 'degraded';
    }

    // Check Redis Connection
    try {
        Cache::store('redis')->get('health_check');
        $health['services']['redis'] = 'ok';
    } catch (\Exception $e) {
        $health['services']['redis'] = 'error: ' . $e->getMessage();
        $health['status'] = 'degraded';
    }

    return response()->json($health, $health['status'] === 'healthy' ? 200 : 503);
});

// Example: Get System Info
Route::get('/system/info', function () {
    return response()->json([
        'app_name' => config('app.name'),
        'environment' => app()->environment(),
        'php_version' => PHP_VERSION,
        'laravel_version' => app()->version(),
        'timezone' => config('app.timezone'),
    ]);
});

// Example: Get Current Time
Route::get('/time', function () {
    return response()->json([
        'timestamp' => now()->timestamp,
        'datetime' => now()->toDateTimeString(),
        'timezone' => config('app.timezone'),
    ]);
});

// Example: Cache Test Endpoint
Route::post('/cache/test', function (Request $request) {
    $key = $request->input('key', 'test_key');
    $value = $request->input('value', 'test_value');
    $ttl = $request->input('ttl', 60);

    Cache::put($key, $value, $ttl);

    return response()->json([
        'message' => 'Value cached successfully',
        'key' => $key,
        'value' => $value,
        'ttl' => $ttl,
    ]);
});

Route::get('/cache/test', function (Request $request) {
    $key = $request->input('key', 'test_key');
    $value = Cache::get($key);

    return response()->json([
        'key' => $key,
        'value' => $value,
        'exists' => Cache::has($key),
    ]);
});

// Example: Database Test Endpoints (PostgreSQL)
Route::get('/database/pgsql/test', function () {
    try {
        $result = DB::connection('pgsql')->select('SELECT version() as version, current_database() as database');
        return response()->json([
            'status' => 'success',
            'connection' => 'pgsql',
            'data' => $result[0] ?? null,
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'connection' => 'pgsql',
            'message' => $e->getMessage(),
        ], 500);
    }
});

// Example: Database Test Endpoints (MongoDB)
Route::get('/database/mongodb/test', function () {
    try {
        $connection = DB::connection('mongodb');
        $collections = $connection->getMongoDB()->listCollections();

        return response()->json([
            'status' => 'success',
            'connection' => 'mongodb',
            'database' => $connection->getDatabaseName(),
            'collections_count' => iterator_count($collections),
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'connection' => 'mongodb',
            'message' => $e->getMessage(),
        ], 500);
    }
});

// Example: Queue Test Endpoint
Route::post('/queue/test', function (Request $request) {
    $message = $request->input('message', 'Test job dispatched');

    // Dispatch a test job
    \App\Jobs\ExampleJob::dispatch($message);

    return response()->json([
        'status' => 'success',
        'message' => 'Job dispatched to queue',
        'payload' => $message,
    ]);
});

/*
|--------------------------------------------------------------------------
| Data Toolbox API Routes
|--------------------------------------------------------------------------
*/

// List all Data Toolbox jobs
Route::get('/toolbox/jobs', function (Request $request) {
    $perPage = $request->input('per_page', 15);
    $jobs = \App\Models\DataToolboxJob::with('latestSnapshot')
        ->paginate($perPage);

    return response()->json($jobs);
});

// Get single Data Toolbox job with latest snapshot
Route::get('/toolbox/jobs/{id}', function ($id) {
    $job = \App\Models\DataToolboxJob::with(['latestSnapshot', 'snapshots' => function ($query) {
        $query->orderBy('executed_at', 'desc')->limit(10);
    }])->findOrFail($id);

    return response()->json($job);
});

// Execute a Data Toolbox job (dispatch to queue)
Route::post('/toolbox/jobs/{id}/execute', function ($id) {
    $job = \App\Models\DataToolboxJob::findOrFail($id);

    if (!$job->is_active) {
        return response()->json([
            'status' => 'error',
            'message' => 'Job is not active',
        ], 400);
    }

    \App\Jobs\ExecuteDataToolboxJob::dispatch($job->id);

    return response()->json([
        'status' => 'success',
        'message' => "Job '{$job->name}' has been dispatched to the queue",
        'job_id' => $job->id,
    ]);
});

// Get snapshot history for a job
Route::get('/toolbox/jobs/{id}/snapshots', function ($id, Request $request) {
    $perPage = $request->input('per_page', 20);
    $job = \App\Models\DataToolboxJob::findOrFail($id);

    $snapshots = $job->snapshots()
        ->orderBy('executed_at', 'desc')
        ->paginate($perPage);

    return response()->json($snapshots);
});

// Get latest snapshot for a job (cached)
Route::get('/toolbox/jobs/{id}/snapshot/latest', function ($id) {
    $job = \App\Models\DataToolboxJob::findOrFail($id);

    $service = app(\App\Services\DataToolboxService::class);
    $cached = $service->getCachedLatestSnapshot($job->id);

    if ($cached) {
        return response()->json([
            'status' => 'success',
            'cached' => true,
            'snapshot' => $cached,
        ]);
    }

    // If not cached, get from database
    $snapshot = $job->latestSnapshot;

    if (!$snapshot) {
        return response()->json([
            'status' => 'success',
            'snapshot' => null,
            'message' => 'No snapshots available yet',
        ], 404);
    }

    return response()->json([
        'status' => 'success',
        'cached' => false,
        'snapshot' => $snapshot,
    ]);
});

/*
|--------------------------------------------------------------------------
| Network Inventory API Routes
|--------------------------------------------------------------------------
*/

// List network devices
Route::get('/inventory/devices', function (Request $request) {
    $query = \App\Models\NetworkDevice::query();

    // Apply filters
    if ($request->has('manufacturer')) {
        $query->where('manufacturer', $request->manufacturer);
    }
    if ($request->has('device_type')) {
        $query->where('device_type', $request->device_type);
    }
    if ($request->has('status')) {
        $query->where('status', $request->status);
    }
    if ($request->has('location')) {
        $query->where('location', 'like', '%' . $request->location . '%');
    }

    $perPage = $request->input('per_page', 50);
    $devices = $query->paginate($perPage);

    return response()->json($devices);
});

// Get inventory statistics
Route::get('/inventory/stats', function () {
    $stats = [
        'total_devices' => \App\Models\NetworkDevice::count(),
        'by_manufacturer' => \App\Models\NetworkDevice::select('manufacturer', DB::raw('count(*) as count'))
            ->groupBy('manufacturer')
            ->get(),
        'by_device_type' => \App\Models\NetworkDevice::select('device_type', DB::raw('count(*) as count'))
            ->groupBy('device_type')
            ->get(),
        'by_status' => \App\Models\NetworkDevice::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get(),
        'active_devices' => \App\Models\NetworkDevice::where('status', 'active')->count(),
    ];

    // Cache for 5 minutes
    return response()->json($stats)->header('Cache-Control', 'public, max-age=300');
});

// Direct exporter test - bypasses TracerProvider entirely
Route::get('/direct-export-test', function () {
    logger()->info('=== DIRECT EXPORT TEST STARTING ===');
    
    try {
        // Create exporter directly
        $endpoint = env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://edot-collector-gateway:4318');
        $tracesEndpoint = rtrim($endpoint, '/') . '/v1/traces';
        
        $debugLog = fopen('php://stderr', 'w');
        $httpClient = new Http\Adapter\Guzzle7\Client(new GuzzleHttp\Client([
            'timeout' => 30,
            'connect_timeout' => 10,
            'http_errors' => false,
            'debug' => $debugLog,
            'on_stats' => function ($stats) {
                logger()->info('!!! HTTP REQUEST MADE !!!', [
                    'url' => (string) $stats->getEffectiveUri(),
                    'status' => $stats->hasResponse() ? $stats->getResponse()->getStatusCode() : 'no_response',
                ]);
            },
        ]));
        
        $httpFactory = new GuzzleHttp\Psr7\HttpFactory();
        $transport = new OpenTelemetry\SDK\Common\Export\Http\PsrTransport(
            $httpClient,
            $httpFactory,
            $httpFactory,
            $tracesEndpoint,
            'application/x-protobuf',
            [],
            [],
            100,
            3
        );
        
        $exporter = new OpenTelemetry\Contrib\Otlp\SpanExporter($transport);
        
        logger()->info('Created exporter', ['endpoint' => $tracesEndpoint]);
        
        // Create a minimal span data
        $span = OpenTelemetry\API\Globals::tracerProvider()
            ->getTracer('test')
            ->spanBuilder('direct-test-span')
            ->startSpan();
        
        logger()->info('Created span', ['span_class' => get_class($span)]);
        
        $span->end();
        
        logger()->info('Span ended');
        
        // If it's a real span (not Noop), try to export it
        if ($span instanceof OpenTelemetry\SDK\Trace\Span) {
            // Get the span data using reflection
            $reflection = new ReflectionClass($span);
            $method = $reflection->getMethod('toSpanData');
            $method->setAccessible(true);
            $spanData = $method->invoke($span);
            
            logger()->info('Got span data', ['span_data_class' => get_class($spanData)]);
            
            // Call export directly
            $result = $exporter->export([$spanData]);
            
            logger()->info('Export called', [
                'result' => $result,
                'result_class' => get_class($result),
            ]);
            
            return response()->json([
                'success' => true,
                'export_result' => (string) $result,
                'message' => 'Check logs for HTTP request',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'error' => 'Got Noop span',
                'span_class' => get_class($span),
            ]);
        }
        
    } catch (\Throwable $e) {
        logger()->error('Direct export test failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);
        
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
        ], 500);
    }
});
