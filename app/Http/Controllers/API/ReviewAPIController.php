<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Models\Review;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ReviewAPIController extends Controller
{
    private ReportService $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Display reviews for a repository.
     */
    public function index(Repository $repository, Request $request): JsonResponse
    {
        $this->authorize('view', $repository);

        $query = $repository->reviews()->with(['findings']);

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->has('result')) {
            $query->where('overall_result', $request->get('result'));
        }

        if ($request->has('from_date')) {
            $query->where('created_at', '>=', $request->get('from_date'));
        }

        if ($request->has('to_date')) {
            $query->where('created_at', '<=', $request->get('to_date'));
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginate
        $reviews = $query->paginate($request->get('per_page', 20));

        return response()->json($reviews);
    }

    /**
     * Display the specified review.
     */
    public function show(Repository $repository, Review $review): JsonResponse
    {
        $this->authorize('view', $repository);

        $review->load(['findings.rule', 'repository']);
        $report = $this->reportService->generateReport($review);

        return response()->json([
            'review' => $review,
            'report' => $report,
        ]);
    }

    /**
     * Retry a failed review.
     */
    public function retry(Repository $repository, Review $review): JsonResponse
    {
        $this->authorize('update', $repository);

        if ($review->status !== 'failed') {
            return response()->json([
                'error' => 'Only failed reviews can be retried'
            ], 400);
        }

        // Reset review status
        $review->update([
            'status' => 'pending',
            'overall_result' => null,
            'summary' => null,
            'completed_at' => null,
        ]);

        // Delete existing findings
        $review->findings()->delete();

        // Re-queue the review job
        \App\Jobs\ProcessCodeReviewJob::dispatch(
            $repository,
            $review->pull_request_number,
            $review->commit_sha,
            'main', // Default base branch
            'feature' // Default head branch
        );

        return response()->json([
            'message' => 'Review retry initiated',
            'review_id' => $review->id,
        ]);
    }

    /**
     * Download review report.
     */
    public function download(Repository $repository, Review $review, string $format = 'json'): JsonResponse
    {
        $this->authorize('view', $repository);

        $review->load(['findings.rule', 'repository']);

        try {
            switch (strtolower($format)) {
                case 'html':
                    $filename = $this->reportService->generateHtmlReport($review);
                    $content = Storage::get($filename);
                    $mimeType = 'text/html';
                    break;

                case 'pdf':
                    $filename = $this->reportService->generatePdfReport($review);
                    $content = Storage::get($filename);
                    $mimeType = 'application/pdf';
                    break;

                case 'json':
                default:
                    $filename = $this->reportService->generateJsonReport($review);
                    $content = Storage::get($filename);
                    $mimeType = 'application/json';
                    break;
            }

            return response()->json([
                'filename' => $filename,
                'content' => base64_encode($content),
                'mime_type' => $mimeType,
                'size' => strlen($content),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to generate report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get global reviews across all user repositories.
     */
    public function globalIndex(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        $query = Review::whereHas('repository', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->with(['repository', 'findings']);

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->has('result')) {
            $query->where('overall_result', $request->get('result'));
        }

        if ($request->has('repository_id')) {
            $query->where('repository_id', $request->get('repository_id'));
        }

        if ($request->has('from_date')) {
            $query->where('created_at', '>=', $request->get('from_date'));
        }

        if ($request->has('to_date')) {
            $query->where('created_at', '<=', $request->get('to_date'));
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginate
        $reviews = $query->paginate($request->get('per_page', 20));

        return response()->json($reviews);
    }

    /**
     * Get recent reviews across all user repositories.
     */
    public function recent(Request $request): JsonResponse
    {
        $user = Auth::user();
        $limit = $request->get('limit', 10);
        
        $reviews = Review::whereHas('repository', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })
        ->with(['repository', 'findings'])
        ->latest()
        ->limit($limit)
        ->get();

        return response()->json($reviews);
    }

    /**
     * Get global review statistics.
     */
    public function globalStatistics(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        $timeRange = $request->get('time_range', '30d');
        $startDate = $this->getStartDate($timeRange);
        
        $reviews = Review::whereHas('repository', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })
        ->where('created_at', '>=', $startDate)
        ->with('findings')
        ->get();

        $totalFindings = $reviews->sum(fn($r) => $r->findings->count());

        $statistics = [
            'total_reviews' => $reviews->count(),
            'total_findings' => $totalFindings,
            'avg_findings_per_review' => $reviews->count() > 0 ? $totalFindings / $reviews->count() : 0,
            'status_breakdown' => [
                'completed' => $reviews->where('status', 'completed')->count(),
                'failed' => $reviews->where('status', 'failed')->count(),
                'in_progress' => $reviews->where('status', 'in_progress')->count(),
                'pending' => $reviews->where('status', 'pending')->count(),
            ],
            'result_breakdown' => [
                'passed' => $reviews->where('overall_result', 'passed')->count(),
                'failed' => $reviews->where('overall_result', 'failed')->count(),
                'warning' => $reviews->where('overall_result', 'warning')->count(),
            ],
            'severity_breakdown' => [
                'error' => $reviews->flatMap(fn($r) => $r->findings)->where('severity', 'error')->count(),
                'warning' => $reviews->flatMap(fn($r) => $r->findings)->where('severity', 'warning')->count(),
                'info' => $reviews->flatMap(fn($r) => $r->findings)->where('severity', 'info')->count(),
            ],
            'time_range' => $timeRange,
        ];

        return response()->json($statistics);
    }

    /**
     * Get start date based on time range.
     */
    private function getStartDate(string $timeRange): \Carbon\Carbon
    {
        return match ($timeRange) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            '1y' => now()->subYear(),
            default => now()->subDays(30),
        };
    }
}