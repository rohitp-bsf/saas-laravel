<?php

namespace App\Http\Controllers;

use App\Models\Repository;
use App\Models\Configuration;
use App\Models\Rule;
use App\Services\GitProviderService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RepositoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $user = Auth::user();
        $repositories = $user->repositories()->with('configuration')->latest()->get();
        $oauthTokens = $user->oauthTokens;
        
        return Inertia::render('Repositories/Index', [
            'repositories' => $repositories,
            'connectedProviders' => $oauthTokens->pluck('provider')->toArray(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $user = Auth::user();
        $connectedProviders = $user->oauthTokens->pluck('provider')->toArray();
        
        $availableRepositories = [];
        
        // Fetch repositories from connected providers
        foreach ($connectedProviders as $provider) {
            try {
                $gitService = new GitProviderService($user, $provider);
                $repos = $gitService->getRepositories();
                
                // Log the number of repos fetched per provider
                \Log::info("Fetched {$provider} repositories", ['count' => count($repos)]);
                
                // Log sample of repositories for debugging
                if (!empty($repos)) {
                    $sampleRepos = array_slice($repos, 0, 3); // First 3 repos
                    \Log::info("Sample {$provider} repositories", ['sample' => $sampleRepos]);
                }
                
                foreach ($repos as $repo) {
                    $repo['provider'] = $provider;
                    $availableRepositories[] = $repo;
                }
            } catch (\Exception $e) {
                // Log error and continue with other providers
                logger()->error("Failed to fetch repositories from {$provider}: " . $e->getMessage(), [
                    'exception' => $e
                ]);
            }
        }
        
        // Log total available repositories before filtering
        \Log::info("Total available repositories before filtering", ['count' => count($availableRepositories)]);
        
        // Filter out already connected repositories
        $connectedRepoUrls = $user->repositories->pluck('repository_url')->toArray();
        $availableRepositories = array_filter($availableRepositories, function ($repo) use ($connectedRepoUrls) {
            return !in_array($repo['url'], $connectedRepoUrls);
        });
        
        // Log total available repositories after filtering
        \Log::info("Total available repositories after filtering", ['count' => count($availableRepositories)]);
        
        // Group repositories by organization
        $groupedRepositories = $this->groupRepositoriesByOrganization(array_values($availableRepositories));
        
        // Log organization grouping
        \Log::info("Grouped repositories by organization", ['organizations' => array_keys($groupedRepositories)]);
        
        // Additional debugging info
        $orgCounts = [];
        foreach ($groupedRepositories as $orgName => $orgData) {
            $orgCounts[$orgName] = count($orgData['repositories']);
        }
        \Log::info("Repository count by organization", $orgCounts);
        
        return Inertia::render('Repositories/Create', [
            'availableRepositories' => array_values($availableRepositories),
            'groupedRepositories' => $groupedRepositories,
            'connectedProviders' => $connectedProviders,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'provider' => 'required|in:github,gitlab,bitbucket',
            'repository_url' => 'required|url|unique:repositories,repository_url',
            'full_name' => 'required|string',
            'default_branch' => 'required|string',
        ]);
        
        $repository = Repository::create([
            'user_id' => Auth::id(),
            'provider' => $request->provider,
            'repository_url' => $request->repository_url,
            'full_name' => $request->full_name,
            'default_branch' => $request->default_branch,
            'webhook_secret' => Str::random(32),
            'is_active' => true,
        ]);
        
        // Create default configuration
        $this->createDefaultConfiguration($repository);
        
        return redirect()->route('repositories.index')
            ->with('success', 'Repository connected successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Repository $repository): Response
    {
        $this->authorize('view', $repository);
        
        $repository->load([
            'reviews' => function ($query) {
                $query->latest()->limit(10);
            },
            'reviews.findings',
            'configuration',
        ]);
        
        return Inertia::render('Repositories/Show', [
            'repository' => $repository,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Repository $repository): Response
    {
        $this->authorize('update', $repository);
        
        $repository->load('configuration');
        $rules = Rule::active()->orderBy('category')->orderBy('name')->get();
        
        return Inertia::render('Repositories/Edit', [
            'repository' => $repository,
            'rules' => $rules->groupBy('category'),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Repository $repository): RedirectResponse
    {
        $this->authorize('update', $repository);
        
        $request->validate([
            'default_branch' => 'required|string',
            'is_active' => 'boolean',
            'rules_config' => 'array',
            'thresholds' => 'array',
        ]);
        
        $repository->update([
            'default_branch' => $request->default_branch,
            'is_active' => $request->boolean('is_active', true),
        ]);
        
        // Update configuration
        $repository->configuration->update([
            'rules_config' => $request->rules_config ?? [],
            'thresholds' => $request->thresholds ?? [],
        ]);
        
        return redirect()->route('repositories.show', $repository)
            ->with('success', 'Repository updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Repository $repository): RedirectResponse
    {
        $this->authorize('delete', $repository);
        
        $repository->delete();
        
        return redirect()->route('repositories.index')
            ->with('success', 'Repository disconnected successfully!');
    }
    
    /**
     * Toggle repository active status.
     */
    public function toggle(Repository $repository): RedirectResponse
    {
        $this->authorize('update', $repository);
        
        $repository->update([
            'is_active' => !$repository->is_active,
        ]);
        
        $status = $repository->is_active ? 'activated' : 'deactivated';
        
        return redirect()->back()
            ->with('success', "Repository {$status} successfully!");
    }
    
    /**
     * Automatically connect repositories from all connected providers.
     */
    public function autoConnect(): RedirectResponse
    {
        $user = Auth::user();
        $connectedProviders = $user->oauthTokens->pluck('provider')->toArray();
        
        $connectedCount = 0;
        $alreadyConnectedCount = 0;
        
        // Fetch repositories from connected providers
        foreach ($connectedProviders as $provider) {
            try {
                $gitService = new GitProviderService($user, $provider);
                $repos = $gitService->getRepositories();
                
                foreach ($repos as $repo) {
                    // Check if repository is already connected
                    $existingRepo = $user->repositories()
                        ->where('repository_url', $repo['url'])
                        ->first();
                    
                    if ($existingRepo) {
                        $alreadyConnectedCount++;
                        continue;
                    }
                    
                    // Connect the repository
                    $repository = $user->repositories()->create([
                        'provider' => $provider,
                        'repository_url' => $repo['url'],
                        'full_name' => $repo['full_name'],
                        'default_branch' => $repo['default_branch'],
                        'webhook_secret' => Str::random(32),
                        'is_active' => true,
                    ]);
                    
                    // Create default configuration
                    $this->createDefaultConfiguration($repository);
                    
                    $connectedCount++;
                }
            } catch (\Exception $e) {
                // Log error and continue with other providers
                logger()->error("Failed to auto-connect repositories from {$provider}: " . $e->getMessage(), [
                    'exception' => $e
                ]);
            }
        }
        
        $message = "Auto-connection complete. Connected {$connectedCount} new repositories.";
        if ($alreadyConnectedCount > 0) {
            $message .= " {$alreadyConnectedCount} repositories were already connected.";
        }
        
        return redirect()->route('repositories.index')
            ->with('success', $message);
    }
    
    /**
     * Create default configuration for a new repository.
     */
    private function createDefaultConfiguration(Repository $repository): void
    {
        $rules = Rule::active()->get();
        $rulesConfig = [];
        
        foreach ($rules as $rule) {
            $rulesConfig[$rule->code] = [
                'enabled' => true,
                'severity' => $rule->default_severity,
            ];
        }
        
        Configuration::create([
            'repository_id' => $repository->id,
            'rules_config' => $rulesConfig,
            'thresholds' => [
                'max_errors' => 0,
                'max_warnings' => 5,
                'block_on_failure' => true,
            ],
            'is_active' => true,
        ]);
    }
    
    /**
     * Group repositories by organization.
     */
    private function groupRepositoriesByOrganization(array $repositories): array
    {
        $grouped = [];
        
        foreach ($repositories as $repository) {
            $organization = $repository['organization'] ?? 'Unknown';
            
            if (!isset($grouped[$organization])) {
                $grouped[$organization] = [
                    'name' => $organization,
                    'repositories' => []
                ];
            }
            
            $grouped[$organization]['repositories'][] = $repository;
        }
        
        // Sort organizations alphabetically
        ksort($grouped);
        
        // Log organization counts
        foreach ($grouped as $orgName => $orgData) {
            \Log::info("Organization {$orgName} has repositories", ['count' => count($orgData['repositories'])]);
        }
        
        return $grouped;
    }
}