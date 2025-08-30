<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GitProviderService;
use Illuminate\Console\Command;

class DebugRepositoriesCommand extends Command
{
    protected $signature = 'debug:repositories {userId} {--provider=}';
    protected $description = 'Debug repository fetching for a user';

    public function handle()
    {
        $userId = $this->argument('userId');
        $providerFilter = $this->option('provider');
        
        $user = User::find($userId);
        
        if (!$user) {
            $this->error("User with ID {$userId} not found.");
            return 1;
        }
        
        $this->info("Fetching repositories for user: {$user->name} (ID: {$user->id})");
        
        $oauthTokens = $user->oauthTokens;
        $this->info("User has " . $oauthTokens->count() . " OAuth tokens");
        
        foreach ($oauthTokens as $token) {
            // Skip if provider filter is specified and doesn't match
            if ($providerFilter && $providerFilter !== $token->provider) {
                continue;
            }
            
            $this->info("Fetching repositories from {$token->provider}");
            
            try {
                $gitService = new GitProviderService($user, $token->provider);
                $repos = $gitService->getRepositories();
                
                $this->info("Found {$token->provider} repositories: " . count($repos));
                
                // Check for duplicates
                $repoIds = array_column($repos, 'id');
                $uniqueRepoIds = array_unique($repoIds);
                if (count($repoIds) !== count($uniqueRepoIds)) {
                    $this->warn("Warning: Found " . (count($repoIds) - count($uniqueRepoIds)) . " duplicate repositories");
                }
                
                // Group by organization
                $orgs = [];
                foreach ($repos as $repo) {
                    $org = $repo['organization'] ?? 'Unknown';
                    if (!isset($orgs[$org])) {
                        $orgs[$org] = 0;
                    }
                    $orgs[$org]++;
                }
                
                foreach ($orgs as $org => $count) {
                    $this->line("  {$org}: {$count} repositories");
                }
                
                // Show details for the specific organization the user mentioned
                $this->line("\nRepository details:");
                foreach (array_slice($repos, 0, 10) as $repo) {
                    $org = $repo['organization'] ?? 'Unknown';
                    // Fix: Add provider to repo data for display
                    $provider = $token->provider;
                    $this->line("  {$org}/{$repo['name']} ({$provider}) - {$repo['url']}");
                }
                
                if (count($repos) > 10) {
                    $this->line("  ... and " . (count($repos) - 10) . " more repositories");
                }
                
            } catch (\Exception $e) {
                $this->error("Failed to fetch {$token->provider} repositories: " . $e->getMessage());
                $this->error("Stack trace: " . $e->getTraceAsString());
            }
        }
        
        return 0;
    }
}