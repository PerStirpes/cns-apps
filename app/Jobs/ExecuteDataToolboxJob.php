<?php

namespace App\Jobs;

use App\Models\DataToolboxJob;
use App\Services\DataToolboxService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ExecuteDataToolboxJob implements ShouldQueue
{
    use Queueable;

    public int $jobId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $jobId)
    {
        $this->jobId = $jobId;
    }

    /**
     * Execute the job.
     */
    public function handle(DataToolboxService $service): void
    {
        $job = DataToolboxJob::find($this->jobId);

        if (!$job) {
            Log::warning("Data Toolbox Job {$this->jobId} not found, skipping execution");
            return;
        }

        if (!$job->is_active) {
            Log::info("Data Toolbox Job {$this->jobId} ({$job->name}) is not active, skipping execution");
            return;
        }

        Log::info("Executing Data Toolbox Job {$this->jobId} ({$job->name})");

        // Execute the job via the service
        $snapshot = $service->executeJob($job);

        Log::info("Data Toolbox Job {$this->jobId} ({$job->name}) completed", [
            'status' => $snapshot->status,
            'row_count' => $snapshot->row_count,
        ]);
    }

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 30;
}
