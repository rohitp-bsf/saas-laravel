<?php

namespace App\Http\Controllers;

use App\Models\OAuthToken;
use App\Models\Repository;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the application dashboard.
     */
    public function index(): Response
    {
        $user = Auth::user();
        
        // Get user's repositories
        $repositories = $user->repositories()
            ->with('configuration')
            ->latest()
            ->limit(10)
            ->get();
        
        // Get recent reviews across all user repositories
        $recentReviews = Review::whereHas('repository', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with(['repository'])
            ->latest()
            ->limit(10)
            ->get();
        
        // Calculate statistics
        $allUserReviews = Review::whereHas('repository', function ($query) use ($user) {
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
        
        // Get connected providers
        $connectedProviders = OAuthToken::where('user_id', $user->id)
            ->pluck('provider')
            ->toArray();
        
        return Inertia::render('Dashboard', [
            'repositories' => $repositories,
            'recentReviews' => $recentReviews,
            'stats' => $stats,
            'connectedProviders' => $connectedProviders,
        ]);
    }
}