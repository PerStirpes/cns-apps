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
