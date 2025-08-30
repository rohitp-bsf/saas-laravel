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

class PostPRCommentJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $timeout = 60;
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Repository $repository,
        public int $pullRequestNumber,
        public string $comment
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

            $success = $gitService->postPullRequestComment(
                $this->repository,
                $this->pullRequestNumber,
                $this->comment
            );

            if ($success) {
                Log::info('PR comment posted successfully', [
                    'repository' => $this->repository->full_name,
                    'pr_number' => $this->pullRequestNumber,
                ]);
            } else {
                Log::warning('Failed to post PR comment', [
                    'repository' => $this->repository->full_name,
                    'pr_number' => $this->pullRequestNumber,
                ]);
            }
        } catch (Exception $e) {
            Log::error('Error posting PR comment', [
                'repository' => $this->repository->full_name,
                'pr_number' => $this->pullRequestNumber,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
