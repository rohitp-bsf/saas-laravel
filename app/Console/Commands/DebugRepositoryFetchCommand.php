<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GitProviderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class DebugRepositoryFetchCommand extends Command
{
    protected $signature = 'debug:repositories-fetch {userId} {provider}';
    protected $description = 'Debug repository fetching for a specific user and provider';

    public function handle()
    {
        $userId = $this->argument('userId');
        $provider = $this->argument('provider');

        $user = User::find($userId);
        if (!$user) {
            $this->error("User not found: {$userId}");
            return 1;
        }

        $this->info("Fetching repositories for user: {$user->id} ({$user->email})");
        $this->info("Provider: {$provider}");

        // Get the OAuth token
        $oauthToken = $user->getOAuthToken($provider);
        if (!$oauthToken || $oauthToken->isExpired()) {
            $this->error("No valid OAuth token found for {$provider}");
            return 1;
        }

        $token = $oauthToken->access_token;
        $this->info("Using OAuth token: " . substr($token, 0, 10) . '...');

        // Test the direct API call to see what's happening
        $this->info("Testing direct API call...");
        
        switch ($provider) {
            case 'github':
                $this->testGitHubAPI($token);
                break;
            case 'gitlab':
                $this->testGitLabAPI($token);
                break;
            case 'bitbucket':
                $this->testBitbucketAPI($token);
                break;
            default:
                $this->error("Unsupported provider: {$provider}");
                return 1;
        }

        return 0;
    }

    private function testGitHubAPI(string $token)
    {
        $page = 1;
        $per_page = 100;
        $totalRepos = 0;
        $totalPages = 0;
        
        do {
            $this->info("Fetching page {$page}...");
            $response = Http::withToken($token)->get('https://api.github.com/user/repos', [
                'affiliation' => 'owner,collaborator,organization_member',
                'visibility' => 'all',
                'sort' => 'updated',
                'per_page' => $per_page,
                'page' => $page,
            ]);
            
            if (!$response->successful()) {
                $this->error("GitHub API request failed: " . $response->status());
                $this->error("Response body: " . $response->body());
                return;
            }
            
            // Log rate limiting
            $remaining = $response->header('X-RateLimit-Remaining');
            $resetTime = $response->header('X-RateLimit-Reset');
            $this->line("Rate limit: {$remaining} remaining");
            
            $repos = $response->json();
            $repoCount = count($repos);
            $totalRepos += $repoCount;
            $totalPages++;
            
            $this->line("Page {$page}: {$repoCount} repositories (Total: {$totalRepos})");
            
            // Check if we have more pages
            $linkHeader = $response->header('Link');
            $hasNextPage = $linkHeader && strpos($linkHeader, 'rel="next"') !== false;
            
            if (!$hasNextPage || empty($repos) || $repoCount < $per_page) {
                $this->info("No more pages or reached end of results");
                break;
            }
            
            $page++;
            
            // Safety check
            if ($page > 30) {
                $this->warn("Safety limit reached (30 pages)");
                break;
            }
            
            // Add a small delay to avoid rate limiting
            sleep(1);
            
        } while (true);
        
        $this->info("GitHub API test complete:");
        $this->info("Total pages: {$totalPages}");
        $this->info("Total repositories: {$totalRepos}");
    }

    private function testGitLabAPI(string $token)
    {
        $page = 1;
        $per_page = 100;
        $totalProjects = 0;
        $totalPages = 0;
        
        do {
            $this->info("Fetching page {$page}...");
            $response = Http::withToken($token)->get('https://gitlab.com/api/v4/projects', [
                'membership' => true,
                'order_by' => 'last_activity_at',
                'per_page' => $per_page,
                'page' => $page,
                'owned' => false,
                'starred' => false,
            ]);
            
            if (!$response->successful()) {
                $this->error("GitLab API request failed: " . $response->status());
                $this->error("Response body: " . $response->body());
                return;
            }
            
            // Log rate limiting
            $remaining = $response->header('RateLimit-Remaining');
            if ($remaining !== null) {
                $this->line("Rate limit: {$remaining} remaining");
            }
            
            $projects = $response->json();
            $projectCount = count($projects);
            $totalProjects += $projectCount;
            $totalPages++;
            
            $this->line("Page {$page}: {$projectCount} projects (Total: {$totalProjects})");
            
            // Check if we have more pages
            $linkHeader = $response->header('Link');
            $hasNextPage = $linkHeader && strpos($linkHeader, 'rel="next"') !== false;
            
            if (!$hasNextPage || empty($projects) || $projectCount < $per_page) {
                $this->info("No more pages or reached end of results");
                break;
            }
            
            $page++;
            
            // Safety check
            if ($page > 30) {
                $this->warn("Safety limit reached (30 pages)");
                break;
            }
            
            // Add a small delay to avoid rate limiting
            sleep(1);
            
        } while (true);
        
        $this->info("GitLab API test complete:");
        $this->info("Total pages: {$totalPages}");
        $this->info("Total projects: {$totalProjects}");
    }

    private function testBitbucketAPI(string $token)
    {
        $page = 1;
        $pagelen = 100;
        $totalRepos = 0;
        $totalPages = 0;
        
        do {
            $this->info("Fetching page {$page}...");
            $response = Http::withToken($token)->get('https://api.bitbucket.org/2.0/repositories', [
                'role' => 'member',
                'sort' => '-updated_on',
                'pagelen' => $pagelen,
                'page' => $page,
                'q' => 'project.is_private != "deleted"',
            ]);
            
            if (!$response->successful()) {
                $this->error("Bitbucket API request failed: " . $response->status());
                $this->error("Response body: " . $response->body());
                return;
            }
            
            $data = $response->json();
            $repos = $data['values'] ?? [];
            $repoCount = count($repos);
            $totalRepos += $repoCount;
            $totalPages++;
            
            $this->line("Page {$page}: {$repoCount} repositories (Total: {$totalRepos})");
            
            // Check if we have more pages
            $hasNextPage = isset($data['next']) && !empty($data['next']);
            
            if (!$hasNextPage || empty($repos) || $repoCount < $pagelen) {
                $this->info("No more pages or reached end of results");
                break;
            }
            
            $page++;
            
            // Safety check
            if ($page > 30) {
                $this->warn("Safety limit reached (30 pages)");
                break;
            }
            
            // Add a small delay to avoid rate limiting
            sleep(1);
            
        } while (true);
        
        $this->info("Bitbucket API test complete:");
        $this->info("Total pages: {$totalPages}");
        $this->info("Total repositories: {$totalRepos}");
    }
}