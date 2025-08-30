<?php

use App\Http\Controllers\API\RepositoryAPIController;
use App\Http\Controllers\API\ReviewAPIController;
use App\Http\Controllers\API\RuleAPIController;
use App\Http\Controllers\API\AnalyticsAPIController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Public API endpoints for webhooks and external integrations
Route::prefix('v1')->group(function () {
    
    // Webhook status endpoint (public)
    Route::get('webhook/status/{repository}', function ($repositoryId) {
        return response()->json(['status' => 'active', 'repository_id' => $repositoryId]);
    });

    // Protected API endpoints requiring authentication
    Route::middleware('auth:sanctum')->group(function () {
        
        // Repository endpoints
        Route::prefix('repositories')->group(function () {
            Route::get('/', [RepositoryAPIController::class, 'index']);
            Route::post('/', [RepositoryAPIController::class, 'store']);
            Route::get('{repository}', [RepositoryAPIController::class, 'show']);
            Route::put('{repository}', [RepositoryAPIController::class, 'update']);
            Route::delete('{repository}', [RepositoryAPIController::class, 'destroy']);
            Route::patch('{repository}/toggle', [RepositoryAPIController::class, 'toggle']);
            
            // Repository configuration
            Route::get('{repository}/configuration', [RepositoryAPIController::class, 'getConfiguration']);
            Route::put('{repository}/configuration', [RepositoryAPIController::class, 'updateConfiguration']);
            Route::post('{repository}/configuration/reset', [RepositoryAPIController::class, 'resetConfiguration']);
            
            // Repository reviews
            Route::get('{repository}/reviews', [ReviewAPIController::class, 'index']);
            Route::get('{repository}/reviews/{review}', [ReviewAPIController::class, 'show']);
            Route::post('{repository}/reviews/{review}/retry', [ReviewAPIController::class, 'retry']);
            Route::get('{repository}/reviews/{review}/download/{format}', [ReviewAPIController::class, 'download']);
            
            // Repository analytics
            Route::get('{repository}/analytics', [AnalyticsAPIController::class, 'show']);
            Route::get('{repository}/analytics/trends', [AnalyticsAPIController::class, 'trends']);
            Route::get('{repository}/analytics/violations', [AnalyticsAPIController::class, 'violations']);
            Route::get('{repository}/analytics/hotspots', [AnalyticsAPIController::class, 'hotspots']);
        });
        
        // Rules endpoints
        Route::prefix('rules')->group(function () {
            Route::get('/', [RuleAPIController::class, 'index']);
            Route::get('{rule}', [RuleAPIController::class, 'show']);
            Route::get('categories', [RuleAPIController::class, 'categories']);
            Route::get('search', [RuleAPIController::class, 'search']);
        });
        
        // Reviews endpoints (global)
        Route::prefix('reviews')->group(function () {
            Route::get('/', [ReviewAPIController::class, 'globalIndex']);
            Route::get('recent', [ReviewAPIController::class, 'recent']);
            Route::get('statistics', [ReviewAPIController::class, 'globalStatistics']);
        });
        
        // User dashboard data
        Route::get('dashboard', function (Request $request) {
            $user = $request->user();
            
            $repositories = $user->repositories()->with('configuration')->latest()->limit(10)->get();
            $recentReviews = \App\Models\Review::whereHas('repository', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->with(['repository'])->latest()->limit(10)->get();
            
            $allUserReviews = \App\Models\Review::whereHas('repository', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->with('findings')->get();
            
            $stats = [
                'totalRepositories' => $repositories->count(),
                'totalReviews' => $allUserReviews->count(),
                'passedReviews' => $allUserReviews->where('overall_result', 'passed')->count(),
                'failedReviews' => $allUserReviews->where('overall_result', 'failed')->count(),
                'avgFindingsPerReview' => $allUserReviews->count() > 0 
                    ? $allUserReviews->sum(fn($r) => $r->findings->count()) / $allUserReviews->count()
                    : 0,
            ];
            
            return response()->json([
                'repositories' => $repositories,
                'recentReviews' => $recentReviews,
                'stats' => $stats,
            ]);
        });
    });
});