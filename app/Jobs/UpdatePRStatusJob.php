<?php

namespace App\Jobs;

use App\Models\Repository;
use App\Services\GitProviderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class UpdatePRStatusJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $timeout = 60;
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Repository $repository,
        public string $commitSha,
        public string $status,
        public string $description
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $gitService = new GitProviderService(
                $this->repository->user,
                $this->repository->provider
            );

            $success = $gitService->updatePullRequestStatus(
                $this->repository,
                $this->commitSha,
                $this->status,
                $this->description
            );

            if ($success) {
                Log::info('PR status updated successfully', [
                    'repository' => $this->repository->full_name,
                    'commit_sha' => $this->commitSha,
                    'status' => $this->status,
                ]);
            } else {
                Log::warning('Failed to update PR status', [
                    'repository' => $this->repository->full_name,
                    'commit_sha' => $this->commitSha,
                    'status' => $this->status,
                ]);
            }
        } catch (Exception $e) {
            Log::error('Error updating PR status', [
                'repository' => $this->repository->full_name,
                'commit_sha' => $this->commitSha,
                'status' => $this->status,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
