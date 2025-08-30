<?php

namespace App\Services;

use App\Models\OAuthToken;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GitProviderService
{
    public function __construct(
        private User $user,
        private string $provider
    ) {}

    /**
     * Get repositories from the Git provider.
     */
    public function getRepositories(): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            throw new \Exception('No access token found for ' . $this->provider);
        }

        $response = match ($this->provider) {
            'github' => $this->getGitHubRepositories($token),
            'gitlab' => $this->getGitLabRepositories($token),
            'bitbucket' => $this->getBitbucketRepositories($token),
            default => throw new \Exception('Unsupported provider: ' . $this->provider),
        };

        if (!$response->successful()) {
            throw new \Exception('Failed to fetch repositories: ' . $response->body());
        }

        return $this->formatRepositories($response->json());
    }

    /**
     * Get access token for the provider.
     */
    private function getAccessToken(): ?string
    {
        $oauthToken = $this->user->getOAuthToken($this->provider);
        return $oauthToken && !$oauthToken->isExpired() ? $oauthToken->access_token : null;
    }

    /**
     * Get repositories from GitHub with pagination support.
     */
    private function getGitHubRepositories(string $token): Response
    {
        $allRepos = [];
        
        // Approach 1: Get user repositories with different affiliations
        $affiliations = [
            'owner',  // Repositories owned by the user
            'collaborator',  // Repositories the user is a collaborator on
            'organization_member'  // Repositories the user is a member of an organization
        ];
        
        foreach ($affiliations as $affiliation) {
            $repos = $this->fetchGitHubReposWithPagination($token, [
                'affiliation' => $affiliation,
                'visibility' => 'all',
                'sort' => 'updated'
            ]);
            
            \Log::info("GitHub repos for affiliation {$affiliation}", ['count' => count($repos)]);
            
            // Merge with allRepos, avoiding duplicates
            foreach ($repos as $repo) {
                $exists = false;
                foreach ($allRepos as $existingRepo) {
                    if (isset($existingRepo['id']) && isset($repo['id']) && $existingRepo['id'] === $repo['id']) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $allRepos[] = $repo;
                }
            }
        }
        
        // Approach 2: Get organization repositories directly
        $orgRepos = $this->fetchGitHubOrganizationRepositories($token);
        \Log::info("GitHub organization repositories", ['count' => count($orgRepos)]);
        
        // Merge with allRepos, avoiding duplicates
        foreach ($orgRepos as $repo) {
            $exists = false;
            foreach ($allRepos as $existingRepo) {
                if (isset($existingRepo['id']) && isset($repo['id']) && $existingRepo['id'] === $repo['id']) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $allRepos[] = $repo;
            }
        }
        
        // Approach 3: If we still don't have enough, try without affiliation filter
        if (count($allRepos) < 200) {  // Arbitrary threshold
            $additionalRepos = $this->fetchGitHubReposWithPagination($token, [
                'visibility' => 'all',
                'sort' => 'updated'
            ]);
            
            \Log::info("Additional GitHub repos without affiliation filter", ['count' => count($additionalRepos)]);
            
            // Merge with allRepos, avoiding duplicates
            foreach ($additionalRepos as $repo) {
                $exists = false;
                foreach ($allRepos as $existingRepo) {
                    if (isset($existingRepo['id']) && isset($repo['id']) && $existingRepo['id'] === $repo['id']) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $allRepos[] = $repo;
                }
            }
        }
        
        // Create a new response with combined data
        $combinedJson = json_encode($allRepos);
        return new \Illuminate\Http\Client\Response(
            new \GuzzleHttp\Psr7\Response(200, [], $combinedJson)
        );
    }
    
    /**
     * Fetch repositories from GitHub organizations the user is a member of.
     */
    private function fetchGitHubOrganizationRepositories(string $token): array
    {
        $allRepos = [];
        
        // First, get organizations the user is a member of
        $orgs = $this->fetchGitHubOrganizations($token);
        \Log::info("GitHub organizations", ['count' => count($orgs)]);
        
        // For each organization, fetch its repositories
        foreach ($orgs as $org) {
            $orgName = $org['login'] ?? '';
            if (!$orgName) {
                continue;
            }
            
            try {
                $repos = $this->fetchGitHubOrgReposWithPagination($token, $orgName);
                \Log::info("GitHub repos for organization {$orgName}", ['count' => count($repos)]);
                
                $allRepos = array_merge($allRepos, $repos);
            } catch (\Exception $e) {
                \Log::error("Failed to fetch repositories for organization {$orgName}: " . $e->getMessage());
            }
        }
        
        return $allRepos;
    }
    
    /**
     * Fetch organizations the user is a member of.
     */
    private function fetchGitHubOrganizations(string $token): array
    {
        $response = Http::withToken($token)->get('https://api.github.com/user/orgs', [
            'per_page' => 100
        ]);
        
        if (!$response->successful()) {
            \Log::error('GitHub organizations request failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return [];
        }
        
        return $response->json() ?: [];
    }
    
    /**
     * Fetch repositories for a specific GitHub organization with pagination.
     */
    private function fetchGitHubOrgReposWithPagination(string $token, string $orgName): array
    {
        $allRepos = [];
        $page = 1;
        $per_page = 100;
        
        do {
            $response = Http::withToken($token)->get("https://api.github.com/orgs/{$orgName}/repos", [
                'type' => 'all',  // all, public, private, forks, sources, member
                'sort' => 'updated',
                'direction' => 'desc',
                'per_page' => $per_page,
                'page' => $page,
            ]);
            
            if (!$response->successful()) {
                \Log::error("GitHub organization repos request failed for {$orgName}", [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                break;
            }
            
            $repos = $response->json();
            if (!is_array($repos)) {
                break;
            }
            
            $allRepos = array_merge($allRepos, $repos);
            
            // Check if we have more pages
            $linkHeader = $response->header('Link');
            $hasNextPage = $linkHeader && strpos($linkHeader, 'rel="next"') !== false;
            
            // If there's no next page link or we've reached an empty page, stop
            if (!$hasNextPage || empty($repos)) {
                break;
            }
            
            $page++;
            
            // Safety check
            if ($page > 20) {
                \Log::warning("GitHub organization repos fetch limit reached for {$orgName}", [
                    'pages_fetched' => $page,
                    'repositories_count' => count($allRepos)
                ]);
                break;
            }
        } while (true);
        
        return $allRepos;
    }
    
    /**
     * Fetch GitHub repositories with pagination support.
     */
    private function fetchGitHubReposWithPagination(string $token, array $params): array
    {
        $allRepos = [];
        $page = 1;
        $per_page = 100;
        
        do {
            $response = Http::withToken($token)->get('https://api.github.com/user/repos', array_merge($params, [
                'per_page' => $per_page,
                'page' => $page,
            ]));
            
            if (!$response->successful()) {
                \Log::error('GitHub API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'params' => $params
                ]);
                break;
            }
            
            // Log rate limiting information
            $remaining = $response->header('X-RateLimit-Remaining');
            $resetTime = $response->header('X-RateLimit-Reset');
            \Log::info('GitHub API Rate Limit', [
                'remaining' => $remaining,
                'reset_time' => $resetTime,
                'page' => $page,
                'params' => $params
            ]);
            
            $repos = $response->json();
            if (!is_array($repos)) {
                break;
            }
            
            $allRepos = array_merge($allRepos, $repos);
            
            // Check if we have more pages using the Link header
            $linkHeader = $response->header('Link');
            $hasNextPage = $linkHeader && strpos($linkHeader, 'rel="next"') !== false;
            
            // Log pagination info
            \Log::info('GitHub API Pagination', [
                'page' => $page,
                'repos_count' => count($repos),
                'has_next_page' => $hasNextPage,
                'link_header' => $linkHeader
            ]);
            
            // If there's no next page link or we've reached an empty page, stop
            if (!$hasNextPage || empty($repos)) {
                break;
            }
            
            $page++;
            
            // Safety check to prevent infinite loops - increase limit for large orgs
            if ($page > 30) { // Increase limit to 30 pages for very large organizations
                \Log::warning('GitHub repository fetch limit reached', [
                    'pages_fetched' => $page,
                    'repositories_count' => count($allRepos),
                    'params' => $params
                ]);
                break;
            }
        } while (true); // Continue until we explicitly break
        
        return $allRepos;
    }

    /**
     * Get repositories from GitLab with pagination support.
     */
    private function getGitLabRepositories(string $token): Response
    {
        $allProjects = [];
        $page = 1;
        $per_page = 100;
        
        do {
            $response = Http::withToken($token)->get('https://gitlab.com/api/v4/projects', [
                'membership' => true,  // Include projects where user is member
                'order_by' => 'last_activity_at',
                'per_page' => $per_page,
                'page' => $page,
                'owned' => false,  // Include all projects, not just owned ones
                'starred' => false, // Exclude starred projects to avoid duplicates
            ]);
            
            if (!$response->successful()) {
                \Log::error('GitLab API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                break;
            }
            
            // Log rate limiting information for GitLab
            $remaining = $response->header('RateLimit-Remaining');
            $resetTime = $response->header('RateLimit-Reset');
            if ($remaining !== null) {
                \Log::info('GitLab API Rate Limit', [
                    'remaining' => $remaining,
                    'reset_time' => $resetTime,
                    'page' => $page
                ]);
            }
            
            $projects = $response->json();
            if (!is_array($projects)) {
                break;
            }
            
            $allProjects = array_merge($allProjects, $projects);
            
            // Check if we have more pages
            $linkHeader = $response->header('Link');
            $hasNextPage = $linkHeader && strpos($linkHeader, 'rel="next"') !== false;
            
            // Log pagination info
            \Log::info('GitLab API Pagination', [
                'page' => $page,
                'projects_count' => count($projects),
                'has_next_page' => $hasNextPage
            ]);
            
            // If there's no next page link or we've reached an empty page, stop
            if (!$hasNextPage || empty($projects)) {
                break;
            }
            
            $page++;
            
            // Safety check to prevent infinite loops - increase limit for large orgs
            if ($page > 20) { // Increase limit to 20 pages (2000 projects) for large organizations
                \Log::warning('GitLab repository fetch limit reached', [
                    'pages_fetched' => $page,
                    'repositories_count' => count($allProjects)
                ]);
                break;
            }
        } while (true);
        
        // Create a new response with combined data
        $combinedJson = json_encode($allProjects);
        return new \Illuminate\Http\Client\Response(
            new \GuzzleHttp\Psr7\Response(200, [], $combinedJson)
        );
    }

    /**
     * Get repositories from Bitbucket with pagination support.
     */
    private function getBitbucketRepositories(string $token): Response
    {
        $allRepos = [];
        $page = 1;
        $pagelen = 100;
        
        do {
            $response = Http::withToken($token)->get('https://api.bitbucket.org/2.0/repositories', [
                'role' => 'member',  // Include repositories where user is member
                'sort' => '-updated_on',
                'pagelen' => $pagelen,
                'page' => $page,
                // Add additional parameters to get more repositories
                'q' => 'project.is_private != "deleted"', // Filter out deleted repositories
            ]);
            
            if (!$response->successful()) {
                \Log::error('Bitbucket API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                break;
            }
            
            $data = $response->json();
            $repos = $data['values'] ?? [];
            
            if (!is_array($repos)) {
                break;
            }
            
            $allRepos = array_merge($allRepos, $repos);
            
            // Check if we have more pages
            $hasNextPage = isset($data['next']) && !empty($data['next']);
            
            // Log pagination info
            \Log::info('Bitbucket API Pagination', [
                'page' => $page,
                'repos_count' => count($repos),
                'has_next_page' => $hasNextPage
            ]);
            
            // If there's no next page or we've reached an empty page, stop
            if (!$hasNextPage || empty($repos)) {
                break;
            }
            
            $page++;
            
            // Safety check to prevent infinite loops - increase limit for large orgs
            if ($page > 20) { // Increase limit to 20 pages (2000 repos) for large organizations
                \Log::warning('Bitbucket repository fetch limit reached', [
                    'pages_fetched' => $page,
                    'repositories_count' => count($allRepos)
                ]);
                break;
            }
        } while (true);
        
        // Create a new response with combined data
        $combinedData = ['values' => $allRepos];
        $combinedJson = json_encode($combinedData);
        return new \Illuminate\Http\Client\Response(
            new \GuzzleHttp\Psr7\Response(200, [], $combinedJson)
        );
    }

    /**
     * Format repositories from different providers.
     */
    private function formatRepositories(array $data): array
    {
        return match ($this->provider) {
            'github' => collect($data)->map(function ($repo) {
                return [
                    'id' => $repo['id'],
                    'name' => $repo['name'],
                    'full_name' => $repo['full_name'],
                    'url' => $repo['html_url'],
                    'default_branch' => $repo['default_branch'],
                    'private' => $repo['private'],
                    'organization' => $repo['owner']['login'] ?? null, // Add organization info
                    'owner_type' => $repo['owner']['type'] ?? 'User', // Add owner type
                ];
            })->toArray(),
            'gitlab' => collect($data)->map(function ($repo) {
                // For GitLab, the namespace represents the organization/group
                $namespace = $repo['namespace']['full_path'] ?? $repo['namespace']['name'] ?? null;
                return [
                    'id' => $repo['id'],
                    'name' => $repo['name'],
                    'full_name' => $repo['path_with_namespace'],
                    'url' => $repo['web_url'],
                    'default_branch' => $repo['default_branch'],
                    'private' => $repo['visibility'] !== 'public',
                    'organization' => $namespace, // Add organization info
                    'owner_type' => $repo['namespace']['kind'] ?? 'group', // Add owner type
                ];
            })->toArray(),
            'bitbucket' => collect($data['values'] ?? [])->map(function ($repo) {
                // For Bitbucket, the workspace represents the organization/team
                $workspace = $repo['workspace']['slug'] ?? null;
                return [
                    'id' => $repo['uuid'],
                    'name' => $repo['name'],
                    'full_name' => $repo['full_name'],
                    'url' => $repo['links']['html']['href'],
                    'default_branch' => $repo['mainbranch']['name'] ?? 'main',
                    'private' => $repo['is_private'],
                    'organization' => $workspace, // Add organization info
                    'owner_type' => $repo['workspace']['type'] ?? 'workspace', // Add owner type
                ];
            })->toArray(),
            default => [],
        };
    }
}