<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExampleJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $message
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Log the message
        logger()->info('ExampleJob executed', [
            'message' => $this->message,
            'timestamp' => now()->toDateTimeString(),
        ]);

        // Simulate some work
        sleep(2);

        logger()->info('ExampleJob completed', [
            'message' => $this->message,
        ]);
    }
}
