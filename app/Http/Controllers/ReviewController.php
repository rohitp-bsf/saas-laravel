<?php

namespace App\Http\Controllers;

use App\Models\Repository;
use App\Models\Review;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ReviewController extends Controller
{
    private ReportService $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Display reviews for a repository.
     */
    public function index(Repository $repository): InertiaResponse
    {
        $this->authorize('view', $repository);

        $reviews = $repository->reviews()
            ->with(['findings'])
            ->latest()
            ->paginate(20);

        $statistics = $this->reportService->generateRepositoryStatistics($repository);

        return Inertia::render('Reviews/Index', [
            'repository' => $repository,
            'reviews' => $reviews,
            'statistics' => $statistics,
        ]);
    }

    /**
     * Show a specific review.
     */
    public function show(Repository $repository, Review $review): InertiaResponse
    {
        $this->authorize('view', $repository);

        $review->load(['findings.rule', 'repository']);
        $report = $this->reportService->generateReport($review);

        return Inertia::render('Reviews/Show', [
            'repository' => $repository,
            'review' => $review,
            'report' => $report,
        ]);
    }

    /**
     * Download report in various formats.
     */
    public function downloadReport(Repository $repository, Review $review, string $format = 'json'): Response
    {
        $this->authorize('view', $repository);

        $review->load(['findings.rule', 'repository']);

        switch (strtolower($format)) {
            case 'html':
                $filename = $this->reportService->generateHtmlReport($review);
                $content = Storage::get($filename);
                $mimeType = 'text/html';
                $extension = 'html';
                break;

            case 'pdf':
                $filename = $this->reportService->generatePdfReport($review);
                $content = Storage::get($filename);
                $mimeType = 'application/pdf';
                $extension = 'pdf';
                break;

            case 'json':
            default:
                $filename = $this->reportService->generateJsonReport($review);
                $content = Storage::get($filename);
                $mimeType = 'application/json';
                $extension = 'json';
                break;
        }

        $downloadName = "review_{$review->id}_{$review->commit_sha}.{$extension}";

        return response($content, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "attachment; filename=\"{$downloadName}\"",
        ]);
    }

    /**
     * Get review data as JSON (for API access).
     */
    public function getReviewData(Repository $repository, Review $review): JsonResponse
    {
        $this->authorize('view', $repository);

        $review->load(['findings.rule', 'repository']);
        $report = $this->reportService->generateReport($review);

        return response()->json($report);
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
     * Get review statistics for a repository.
     */
    public function statistics(Repository $repository): JsonResponse
    {
        $this->authorize('view', $repository);

        $statistics = $this->reportService->generateRepositoryStatistics($repository);

        return response()->json($statistics);
    }

    /**
     * Get trending issues across all reviews.
     */
    public function trendingIssues(Repository $repository): JsonResponse
    {
        $this->authorize('view', $repository);

        $reviews = $repository->reviews()
            ->with(['findings.rule'])
            ->where('created_at', '>=', now()->subDays(30))
            ->get();

        $allFindings = $reviews->flatMap(fn($r) => $r->findings);

        $trendingIssues = $allFindings
            ->groupBy('rule_code')
            ->map(function ($findings, $ruleCode) {
                $rule = $findings->first()->rule;
                return [
                    'rule_code' => $ruleCode,
                    'rule_name' => $rule ? $rule->name : 'Unknown Rule',
                    'category' => $rule ? $rule->category : 'unknown',
                    'count' => $findings->count(),
                    'severity' => $rule ? $rule->default_severity : 'warning',
                    'recent_occurrences' => $findings->groupBy(function ($finding) {
                        return $finding->created_at->format('Y-m-d');
                    })->map(fn($dayFindings) => $dayFindings->count())->toArray(),
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->take(10);

        return response()->json($trendingIssues);
    }

    /**
     * Compare two reviews.
     */
    public function compare(Repository $repository, Review $review1, Review $review2): JsonResponse
    {
        $this->authorize('view', $repository);

        $report1 = $this->reportService->generateReport($review1);
        $report2 = $this->reportService->generateReport($review2);

        $comparison = [
            'review1' => $report1,
            'review2' => $report2,
            'differences' => [
                'findings_delta' => $report2['summary']['total_findings'] - $report1['summary']['total_findings'],
                'errors_delta' => $report2['summary']['error_count'] - $report1['summary']['error_count'],
                'warnings_delta' => $report2['summary']['warning_count'] - $report1['summary']['warning_count'],
                'new_violations' => $this->findNewViolations($report1['findings'], $report2['findings']),
                'resolved_violations' => $this->findResolvedViolations($report1['findings'], $report2['findings']),
            ],
        ];

        return response()->json($comparison);
    }

    /**
     * Get review metrics for dashboard.
     */
    public function metrics(Repository $repository): JsonResponse
    {
        $this->authorize('view', $repository);

        $last30Days = $repository->reviews()
            ->where('created_at', '>=', now()->subDays(30))
            ->get();

        $metrics = [
            'total_reviews' => $last30Days->count(),
            'success_rate' => $last30Days->isEmpty() ? 0 : 
                ($last30Days->where('overall_result', 'passed')->count() / $last30Days->count()) * 100,
            'avg_findings_per_review' => $last30Days->isEmpty() ? 0 : 
                $last30Days->sum(fn($r) => $r->summary['total_findings'] ?? 0) / $last30Days->count(),
            'most_active_day' => $last30Days->groupBy(fn($r) => $r->created_at->format('Y-m-d'))
                ->sortByDesc(fn($reviews) => $reviews->count())
                ->keys()
                ->first(),
            'trend_data' => $last30Days->groupBy(fn($r) => $r->created_at->format('Y-m-d'))
                ->map(function ($dayReviews, $date) {
                    return [
                        'date' => $date,
                        'reviews' => $dayReviews->count(),
                        'passed' => $dayReviews->where('overall_result', 'passed')->count(),
                        'failed' => $dayReviews->where('overall_result', 'failed')->count(),
                        'warnings' => $dayReviews->where('overall_result', 'warning')->count(),
                    ];
                })
                ->values(),
        ];

        return response()->json($metrics);
    }

    /**
     * Find new violations between two sets of findings.
     */
    private function findNewViolations(array $oldFindings, array $newFindings): array
    {
        $oldKeys = collect($oldFindings)->map(fn($f) => $f['file_path'] . ':' . $f['line_number'] . ':' . $f['rule_code']);
        $newKeys = collect($newFindings)->map(fn($f) => $f['file_path'] . ':' . $f['line_number'] . ':' . $f['rule_code']);
        
        $newViolationKeys = $newKeys->diff($oldKeys);
        
        return collect($newFindings)
            ->filter(fn($f) => $newViolationKeys->contains($f['file_path'] . ':' . $f['line_number'] . ':' . $f['rule_code']))
            ->values()
            ->toArray();
    }

    /**
     * Find resolved violations between two sets of findings.
     */
    private function findResolvedViolations(array $oldFindings, array $newFindings): array
    {
        $oldKeys = collect($oldFindings)->map(fn($f) => $f['file_path'] . ':' . $f['line_number'] . ':' . $f['rule_code']);
        $newKeys = collect($newFindings)->map(fn($f) => $f['file_path'] . ':' . $f['line_number'] . ':' . $f['rule_code']);
        
        $resolvedKeys = $oldKeys->diff($newKeys);
        
        return collect($oldFindings)
            ->filter(fn($f) => $resolvedKeys->contains($f['file_path'] . ':' . $f['line_number'] . ':' . $f['rule_code']))
            ->values()
            ->toArray();
    }
}
