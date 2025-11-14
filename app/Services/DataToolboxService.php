<?php

namespace App\Services;

use App\Models\DataToolboxJob;
use App\Models\DataToolboxSnapshot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

class DataToolboxService
{
    /**
     * Execute a Data Toolbox job and save the snapshot.
     *
     * @param DataToolboxJob $job
     * @return DataToolboxSnapshot
     */
    public function executeJob(DataToolboxJob $job): DataToolboxSnapshot
    {
        // Update job status
        $job->update([
            'last_status' => 'running',
            'last_run_at' => now(),
        ]);

        $startTime = microtime(true);
        $snapshot = null;

        try {
            // Execute based on job type
            if ($job->type === 'postgres') {
                $data = $this->executePostgresQuery($job);
            } else {
                $data = $this->executeMongoDBQuery($job);
            }

            $executionTime = (microtime(true) - $startTime) * 1000; // Convert to milliseconds

            // Create snapshot
            $snapshot = DataToolboxSnapshot::create([
                'job_id' => $job->id,
                'data' => $data,
                'row_count' => count($data),
                'executed_at' => now(),
                'execution_time_ms' => (int) $executionTime,
                'status' => 'success',
            ]);

            // Update job status
            $job->update([
                'last_status' => 'success',
                'last_error' => null,
            ]);

            // Cache the latest snapshot
            $this->cacheLatestSnapshot($job->id, $snapshot);

            Log::info("Job {$job->id} ({$job->name}) executed successfully", [
                'row_count' => count($data),
                'execution_time_ms' => $executionTime,
            ]);

        } catch (Exception $e) {
            $executionTime = (microtime(true) - $startTime) * 1000;

            // Create failed snapshot
            $snapshot = DataToolboxSnapshot::create([
                'job_id' => $job->id,
                'data' => [],
                'row_count' => 0,
                'executed_at' => now(),
                'execution_time_ms' => (int) $executionTime,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            // Update job status
            $job->update([
                'last_status' => 'failed',
                'last_error' => $e->getMessage(),
            ]);

            Log::error("Job {$job->id} ({$job->name}) failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return $snapshot;
    }

    /**
     * Execute a PostgreSQL query.
     *
     * @param DataToolboxJob $job
     * @return array
     */
    protected function executePostgresQuery(DataToolboxJob $job): array
    {
        if (empty($job->query)) {
            throw new Exception('PostgreSQL query is empty');
        }

        // Execute query using prepared statements for safety
        $results = DB::connection('pgsql')->select($job->query);

        // Convert stdClass objects to arrays
        return array_map(function ($row) {
            return (array) $row;
        }, $results);
    }

    /**
     * Execute a MongoDB query.
     *
     * @param DataToolboxJob $job
     * @return array
     */
    protected function executeMongoDBQuery(DataToolboxJob $job): array
    {
        if (empty($job->collection)) {
            throw new Exception('MongoDB collection is empty');
        }

        $connection = DB::connection('mongodb');
        $collection = $connection->getCollection($job->collection);

        // Get filter criteria (empty array if not set)
        $filter = $job->mongodb_filter ?? [];

        // Execute query
        $cursor = $collection->find($filter);

        // Convert cursor to array
        $results = [];
        foreach ($cursor as $document) {
            $results[] = json_decode(json_encode($document), true);
        }

        return $results;
    }

    /**
     * Cache the latest snapshot for a job.
     *
     * @param int $jobId
     * @param DataToolboxSnapshot $snapshot
     * @return void
     */
    protected function cacheLatestSnapshot(int $jobId, DataToolboxSnapshot $snapshot): void
    {
        $cacheKey = "toolbox:job:{$jobId}:latest";

        // Cache for 1 hour
        Cache::put($cacheKey, [
            'id' => $snapshot->id,
            'data' => $snapshot->data,
            'row_count' => $snapshot->row_count,
            'executed_at' => $snapshot->executed_at->toIso8601String(),
            'execution_time_ms' => $snapshot->execution_time_ms,
            'status' => $snapshot->status,
        ], 3600);
    }

    /**
     * Get cached latest snapshot for a job.
     *
     * @param int $jobId
     * @return array|null
     */
    public function getCachedLatestSnapshot(int $jobId): ?array
    {
        $cacheKey = "toolbox:job:{$jobId}:latest";
        return Cache::get($cacheKey);
    }

    /**
     * Clear cache for a job's latest snapshot.
     *
     * @param int $jobId
     * @return void
     */
    public function clearSnapshotCache(int $jobId): void
    {
        $cacheKey = "toolbox:job:{$jobId}:latest";
        Cache::forget($cacheKey);
    }
}
