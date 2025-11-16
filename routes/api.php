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
