<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class ProcessQueueCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue:process {--queue=default} {--timeout=60}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process queue jobs for IntelliReview system';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $queue = $this->option('queue');
        $timeout = $this->option('timeout');

        $this->info("Starting queue worker for queue: {$queue}");
        $this->info("Timeout: {$timeout} seconds");

        // Start the queue worker
        Artisan::call('queue:work', [
            '--queue' => $queue,
            '--timeout' => $timeout,
            '--tries' => 3,
            '--max-jobs' => 100,
            '--max-time' => 3600, // 1 hour
            '--memory' => 512,
            '--verbose' => true,
        ]);

        return Command::SUCCESS;
    }
}
