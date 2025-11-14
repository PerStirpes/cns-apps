<?php

namespace App\Console\Commands;

use App\Models\DataToolboxJob;
use App\Jobs\ExecuteDataToolboxJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Cron\CronExpression;

class RunScheduledDataToolboxJobs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'toolbox:run-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check and dispatch scheduled Data Toolbox jobs that are due to run';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for scheduled Data Toolbox jobs...');

        // Get all active jobs
        $jobs = DataToolboxJob::where('is_active', true)->get();

        if ($jobs->isEmpty()) {
            $this->info('No active jobs found.');
            return Command::SUCCESS;
        }

        $dispatchedCount = 0;

        foreach ($jobs as $job) {
            try {
                // Check if the job is due to run based on cron expression
                if ($this->jobIsDue($job)) {
                    // Dispatch to queue
                    ExecuteDataToolboxJob::dispatch($job->id);

                    $this->info("Dispatched job: {$job->name} (ID: {$job->id})");
                    Log::info("Scheduled job dispatched: {$job->name}", ['job_id' => $job->id]);

                    $dispatchedCount++;
                }
            } catch (\Exception $e) {
                $this->error("Error processing job {$job->id}: {$e->getMessage()}");
                Log::error("Error dispatching scheduled job {$job->id}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        $this->info("Dispatched {$dispatchedCount} job(s) to the queue.");
        Log::info("Scheduled jobs check completed", ['dispatched' => $dispatchedCount]);

        return Command::SUCCESS;
    }

    /**
     * Check if a job is due to run based on its cron expression.
     *
     * @param DataToolboxJob $job
     * @return bool
     */
    protected function jobIsDue(DataToolboxJob $job): bool
    {
        try {
            $cron = new CronExpression($job->cron_expression);

            // Check if the job is due to run now
            return $cron->isDue();
        } catch (\Exception $e) {
            Log::error("Invalid cron expression for job {$job->id}: {$job->cron_expression}", [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
