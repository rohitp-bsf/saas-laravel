<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Services\GitProviderService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RepositoryAPIController extends Controller
{
    /**
     * Display a listing of the user's repositories.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        $query = $user->repositories()->with(['configuration']);
        
        // Apply filters
        if ($request->has('provider')) {
            $query->where('provider', $request->get('provider'));
        }
        
        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }
        
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where('full_name', 'like', "%{$search}%");
        }
        
        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        // Paginate or get all
        if ($request->has('per_page')) {
            $repositories = $query->paginate($request->get('per_page', 15));
        } else {
            $repositories = $query->get();
        }
        
        return response()->json($repositories);
    }

    /**
     * Store a newly created repository.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'provider' => 'required|in:github,gitlab,bitbucket',
            'repository_url' => 'required|url',
            'full_name' => 'required|string',
        ]);

        $user = Auth::user();
        
        // Check if repository already exists
        $existingRepo = $user->repositories()
            ->where('repository_url', $request->repository_url)
            ->first();
            
        if ($existingRepo) {
            return response()->json([
                'error' => 'Repository already connected'
            ], 409);
        }

        try {
            $repository = $user->repositories()->create([
                'provider' => $request->provider,
                'repository_url' => $request->repository_url,
                'full_name' => $request->full_name,
                'webhook_secret' => Str::random(40),
                'is_active' => true,
            ]);

            // Create default configuration
            $repository->configuration()->create([
                'rule_settings' => [
                    'enabled_rules' => [],
                    'disabled_rules' => [],
                ],
                'global_settings' => [
                    'max_errors' => 0,
                    'max_warnings' => 5,
                    'max_info' => 50,
                    'block_on_failure' => false,
                ],
            ]);

            // Set up webhook if possible
            try {
                $gitService = new GitProviderService($user, $request->provider);
                $gitService->createWebhook($repository);
            } catch (\Exception $e) {
                // Log webhook creation failure but don't fail repository creation
                logger()->warning("Failed to create webhook for repository {$repository->id}: " . $e->getMessage());
            }

            $repository->load('configuration');
            
            return response()->json($repository, 201);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to create repository: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified repository.
     */
    public function show(Repository $repository): JsonResponse
    {
        $this->authorize('view', $repository);
        
        $repository->load(['configuration', 'reviews' => function ($query) {
            $query->latest()->limit(10)->with('findings');
        }]);
        
        return response()->json($repository);
    }

    /**
     * Update the specified repository.
     */
    public function update(Request $request, Repository $repository): JsonResponse
    {
        $this->authorize('update', $repository);
        
        $request->validate([
            'is_active' => 'sometimes|boolean',
        ]);

        $repository->update($request->only(['is_active']));
        
        return response()->json($repository);
    }

    /**
     * Remove the specified repository.
     */
    public function destroy(Repository $repository): JsonResponse
    {
        $this->authorize('delete', $repository);
        
        try {
            // Clean up webhook if possible
            $user = Auth::user();
            $gitService = new GitProviderService($user, $repository->provider);
            $gitService->deleteWebhook($repository);
        } catch (\Exception $e) {
            // Log but don't fail deletion
            logger()->warning("Failed to delete webhook for repository {$repository->id}: " . $e->getMessage());
        }
        
        $repository->delete();
        
        return response()->json(['message' => 'Repository deleted successfully']);
    }

    /**
     * Toggle repository active status.
     */
    public function toggle(Repository $repository): JsonResponse
    {
        $this->authorize('update', $repository);
        
        $repository->update([
            'is_active' => !$repository->is_active
        ]);
        
        return response()->json([
            'message' => 'Repository status updated',
            'is_active' => $repository->is_active
        ]);
    }

    /**
     * Get repository configuration.
     */
    public function getConfiguration(Repository $repository): JsonResponse
    {
        $this->authorize('view', $repository);
        
        $configuration = $repository->configuration ?? $repository->configuration()->create([
            'rule_settings' => [],
            'global_settings' => [],
        ]);
        
        return response()->json($configuration);
    }

    /**
     * Update repository configuration.
     */
    public function updateConfiguration(Request $request, Repository $repository): JsonResponse
    {
        $this->authorize('update', $repository);
        
        $request->validate([
            'rule_settings' => 'sometimes|array',
            'global_settings' => 'sometimes|array',
        ]);

        $configuration = $repository->configuration ?? $repository->configuration()->create([
            'rule_settings' => [],
            'global_settings' => [],
        ]);

        $configuration->update($request->only(['rule_settings', 'global_settings']));
        
        return response()->json($configuration);
    }

    /**
     * Reset repository configuration to defaults.
     */
    public function resetConfiguration(Repository $repository): JsonResponse
    {
        $this->authorize('update', $repository);
        
        $configuration = $repository->configuration ?? $repository->configuration()->create([
            'rule_settings' => [],
            'global_settings' => [],
        ]);

        $configuration->update([
            'rule_settings' => [
                'enabled_rules' => [],
                'disabled_rules' => [],
            ],
            'global_settings' => [
                'max_errors' => 0,
                'max_warnings' => 5,
                'max_info' => 50,
                'block_on_failure' => false,
            ],
        ]);
        
        return response()->json([
            'message' => 'Configuration reset to defaults',
            'configuration' => $configuration
        ]);
    }
}