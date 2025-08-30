<?php

// Simple test script to check repository fetching

// Include the autoloader
require_once 'vendor/autoload.php';

use App\Services\GitProviderService;
use App\Models\User;

// Bootstrap Laravel (simplified)
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get the first user
$user = User::first();

if (!$user) {
    echo "No users found in database\n";
    exit(1);
}

echo "Testing repository fetching for user: {$user->name} (ID: {$user->id})\n";

// Get OAuth tokens
$oauthTokens = $user->oauthTokens;
echo "User has " . $oauthTokens->count() . " OAuth tokens\n";

foreach ($oauthTokens as $token) {
    echo "Fetching repositories from {$token->provider}...\n";
    
    try {
        $gitService = new GitProviderService($user, $token->provider);
        $repos = $gitService->getRepositories();
        
        echo "Found " . count($repos) . " {$token->provider} repositories\n";
        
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
            echo "  {$org}: {$count} repositories\n";
        }
        
        // Show first few repositories
        echo "\nFirst 5 repositories:\n";
        for ($i = 0; $i < min(5, count($repos)); $i++) {
            $repo = $repos[$i];
            $org = $repo['organization'] ?? 'Unknown';
            echo "  {$org}/{$repo['name']} ({$repo['provider']})\n";
        }
    } catch (Exception $e) {
        echo "Error fetching {$token->provider} repositories: " . $e->getMessage() . "\n";
    }
}