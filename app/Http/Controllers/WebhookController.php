<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessCodeReviewJob;
use App\Models\Repository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    /**
     * Handle GitHub webhook events.
     */
    public function github(Request $request): Response
    {
        $signature = $request->header('X-Hub-Signature-256');
        $event = $request->header('X-GitHub-Event');
        $payload = $request->getContent();

        // Verify webhook signature
        if (!$this->verifyGitHubSignature($payload, $signature)) {
            Log::warning('Invalid GitHub webhook signature');
            return response('Unauthorized', 401);
        }

        $data = $request->json()->all();

        // Handle pull request events
        if ($event === 'pull_request') {
            $this->handleGitHubPullRequest($data);
        }

        return response('OK', 200);
    }

    /**
     * Handle GitLab webhook events.
     */
    public function gitlab(Request $request): Response
    {
        $token = $request->header('X-Gitlab-Token');
        $event = $request->header('X-Gitlab-Event');
        $payload = $request->getContent();

        // Verify webhook token
        if (!$this->verifyGitLabToken($token)) {
            Log::warning('Invalid GitLab webhook token');
            return response('Unauthorized', 401);
        }

        $data = $request->json()->all();

        // Handle merge request events
        if ($event === 'Merge Request Hook') {
            $this->handleGitLabMergeRequest($data);
        }

        return response('OK', 200);
    }

    /**
     * Handle Bitbucket webhook events.
     */
    public function bitbucket(Request $request): Response
    {
        $signature = $request->header('X-Hub-Signature');
        $event = $request->header('X-Event-Key');
        $payload = $request->getContent();

        // Verify webhook signature
        if (!$this->verifyBitbucketSignature($payload, $signature)) {
            Log::warning('Invalid Bitbucket webhook signature');
            return response('Unauthorized', 401);
        }

        $data = $request->json()->all();

        // Handle pull request events
        if (Str::startsWith($event, 'pullrequest:')) {
            $this->handleBitbucketPullRequest($data);
        }

        return response('OK', 200);
    }

    /**
     * Handle GitHub pull request events.
     */
    private function handleGitHubPullRequest(array $data): void
    {
        $action = $data['action'] ?? null;
        $pullRequest = $data['pull_request'] ?? null;
        $repository = $data['repository'] ?? null;

        if (!$pullRequest || !$repository) {
            Log::warning('Invalid GitHub pull request webhook data');
            return;
        }

        // Only process opened and synchronize (updated) pull requests
        if (!in_array($action, ['opened', 'synchronize'])) {
            return;
        }

        $repoModel = $this->findRepository($repository['html_url'], 'github');
        if (!$repoModel || !$repoModel->is_active) {
            return;
        }

        // Dispatch code review job
        ProcessCodeReviewJob::dispatch(
            $repoModel,
            $pullRequest['number'],
            $pullRequest['head']['sha'],
            $pullRequest['base']['ref'],
            $pullRequest['head']['ref']
        );

        Log::info('GitHub pull request review job dispatched', [
            'repository' => $repoModel->full_name,
            'pr_number' => $pullRequest['number'],
            'commit_sha' => $pullRequest['head']['sha'],
        ]);
    }

    /**
     * Handle GitLab merge request events.
     */
    private function handleGitLabMergeRequest(array $data): void
    {
        $action = $data['object_attributes']['action'] ?? null;
        $mergeRequest = $data['object_attributes'] ?? null;
        $project = $data['project'] ?? null;

        if (!$mergeRequest || !$project) {
            Log::warning('Invalid GitLab merge request webhook data');
            return;
        }

        // Only process open and update actions
        if (!in_array($action, ['open', 'update'])) {
            return;
        }

        $repoModel = $this->findRepository($project['web_url'], 'gitlab');
        if (!$repoModel || !$repoModel->is_active) {
            return;
        }

        // Dispatch code review job
        ProcessCodeReviewJob::dispatch(
            $repoModel,
            $mergeRequest['iid'],
            $mergeRequest['last_commit']['id'],
            $mergeRequest['target_branch'],
            $mergeRequest['source_branch']
        );

        Log::info('GitLab merge request review job dispatched', [
            'repository' => $repoModel->full_name,
            'mr_number' => $mergeRequest['iid'],
            'commit_sha' => $mergeRequest['last_commit']['id'],
        ]);
    }

    /**
     * Handle Bitbucket pull request events.
     */
    private function handleBitbucketPullRequest(array $data): void
    {
        $pullRequest = $data['pullrequest'] ?? null;
        $repository = $data['repository'] ?? null;

        if (!$pullRequest || !$repository) {
            Log::warning('Invalid Bitbucket pull request webhook data');
            return;
        }

        $repoModel = $this->findRepository($repository['links']['html']['href'], 'bitbucket');
        if (!$repoModel || !$repoModel->is_active) {
            return;
        }

        // Dispatch code review job
        ProcessCodeReviewJob::dispatch(
            $repoModel,
            $pullRequest['id'],
            $pullRequest['source']['commit']['hash'],
            $pullRequest['destination']['branch']['name'],
            $pullRequest['source']['branch']['name']
        );

        Log::info('Bitbucket pull request review job dispatched', [
            'repository' => $repoModel->full_name,
            'pr_number' => $pullRequest['id'],
            'commit_sha' => $pullRequest['source']['commit']['hash'],
        ]);
    }

    /**
     * Find repository by URL and provider.
     */
    private function findRepository(string $url, string $provider): ?Repository
    {
        return Repository::where('repository_url', $url)
            ->where('provider', $provider)
            ->first();
    }

    /**
     * Verify GitHub webhook signature.
     */
    private function verifyGitHubSignature(string $payload, ?string $signature): bool
    {
        if (!$signature) {
            return false;
        }

        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, env('WEBHOOK_SECRET_KEY'));
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Verify GitLab webhook token.
     */
    private function verifyGitLabToken(?string $token): bool
    {
        if (!$token) {
            return false;
        }

        return hash_equals(env('WEBHOOK_SECRET_KEY'), $token);
    }

    /**
     * Verify Bitbucket webhook signature.
     */
    private function verifyBitbucketSignature(string $payload, ?string $signature): bool
    {
        if (!$signature) {
            return false;
        }

        $expectedSignature = 'sha1=' . hash_hmac('sha1', $payload, env('WEBHOOK_SECRET_KEY'));
        return hash_equals($expectedSignature, $signature);
    }
}
