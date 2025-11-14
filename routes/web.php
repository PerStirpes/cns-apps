<?php

use Illuminate\Support\Facades\Route;
use App\Models\DataToolboxJob;
use App\Models\DataToolboxSnapshot;
use App\Models\NetworkDevice;
use Illuminate\Support\Facades\DB;

Route::get('/', function () {
    // Gather stats for the dashboard
    $stats = [
        'total_jobs' => DataToolboxJob::count(),
        'active_jobs' => DataToolboxJob::where('is_active', true)->count(),
        'total_devices' => NetworkDevice::count(),
        'total_snapshots' => DataToolboxSnapshot::count(),
    ];

    // Get recent jobs with their latest run info
    $recent_jobs = DataToolboxJob::orderBy('last_run_at', 'desc')
        ->orderBy('created_at', 'desc')
        ->limit(5)
        ->get();

    // Get device counts by manufacturer
    $device_counts = NetworkDevice::select('manufacturer', DB::raw('count(*) as count'))
        ->groupBy('manufacturer')
        ->orderBy('count', 'desc')
        ->get();

    return view('dashboard', compact('stats', 'recent_jobs', 'device_counts'));
});
