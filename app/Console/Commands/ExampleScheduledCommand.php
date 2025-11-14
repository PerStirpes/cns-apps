<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ExampleScheduledCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:collect-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Collect data from external systems (example scheduled job)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting data collection...');

        // Simulate data collection
        $startTime = now();

        // Example: Collect some data
        $data = [
            'timestamp' => $startTime->toDateTimeString(),
            'records_collected' => rand(10, 100),
            'source' => 'external_api',
        ];

        $this->info('Collected ' . $data['records_collected'] . ' records');

        // Log the collection
        logger()->info('Scheduled data collection completed', $data);

        // Example: Store in cache
        \Illuminate\Support\Facades\Cache::put(
            'last_data_collection',
            $data,
            now()->addHours(24)
        );

        $duration = now()->diffInSeconds($startTime);
        $this->info("Data collection completed in {$duration} seconds");

        return Command::SUCCESS;
    }
}
