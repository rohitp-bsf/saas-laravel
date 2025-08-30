<?php

namespace App\Http\Controllers;

use App\Models\Repository;
use App\Models\Review;
use App\Models\Finding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    /**
     * Show analytics for a repository.
     */
    public function show(Repository $repository, Request $request): Response
    {
        $this->authorize('view', $repository);

        $timeRange = $request->get('time_range', '30d');
        $startDate = $this->getStartDate($timeRange);

        // Get reviews within the time range
        $reviews = $repository->reviews()
            ->with(['findings'])
            ->where('created_at', '>=', $startDate)
            ->get();

        $analytics = [
            'overview' => $this->generateOverview($reviews),
            'trend_data' => $this->generateTrendData($reviews, $timeRange),
            'rule_violations' => $this->generateRuleViolations($reviews),
            'file_hotspots' => $this->generateFileHotspots($reviews),
            'severity_breakdown' => $this->generateSeverityBreakdown($reviews),
            'category_breakdown' => $this->generateCategoryBreakdown($reviews),
            'time_analysis' => $this->generateTimeAnalysis($reviews),
        ];

        return Inertia::render('Analytics/Show', [
            'repository' => $repository,
            'analytics' => $analytics,
        ]);
    }

    /**
     * Generate overview statistics.
     */
    private function generateOverview($reviews): array
    {
        $totalFindings = $reviews->sum(fn($r) => $r->findings->count());
        $passedReviews = $reviews->where('overall_result', 'passed')->count();

        return [
            'total_reviews' => $reviews->count(),
            'total_findings' => $totalFindings,
            'avg_findings_per_review' => $reviews->count() > 0 ? $totalFindings / $reviews->count() : 0,
            'pass_rate' => $reviews->count() > 0 ? $passedReviews / $reviews->count() : 0,
            'most_active_period' => $this->getMostActivePeriod($reviews),
        ];
    }

    /**
     * Generate trend data over time.
     */
    private function generateTrendData($reviews, $timeRange): array
    {
        $days = $this->getDaysForRange($timeRange);
        $trendData = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dayReviews = $reviews->filter(function ($review) use ($date) {
                return $review->created_at->isSameDay($date);
            });

            $passedCount = $dayReviews->where('overall_result', 'passed')->count();
            $totalCount = $dayReviews->count();

            $trendData[] = [
                'date' => $date->format('Y-m-d'),
                'reviews' => $totalCount,
                'findings' => $dayReviews->sum(fn($r) => $r->findings->count()),
                'pass_rate' => $totalCount > 0 ? $passedCount / $totalCount : 0,
            ];
        }

        return $trendData;
    }

    /**
     * Generate rule violations summary.
     */
    private function generateRuleViolations($reviews): array
    {
        $allFindings = $reviews->flatMap(fn($r) => $r->findings);
        
        $violations = $allFindings
            ->groupBy('rule_code')
            ->map(function ($findings, $ruleCode) {
                $rule = $findings->first()->rule ?? null;
                $previousCount = $this->getPreviousViolationCount($ruleCode);
                $currentCount = $findings->count();
                
                $trend = 'stable';
                if ($currentCount > $previousCount * 1.1) {
                    $trend = 'up';
                } elseif ($currentCount < $previousCount * 0.9) {
                    $trend = 'down';
                }

                return [
                    'rule_code' => $ruleCode,
                    'rule_name' => $rule ? $rule->name : 'Unknown Rule',
                    'category' => $rule ? $rule->category : 'unknown',
                    'count' => $currentCount,
                    'severity' => $rule ? $rule->default_severity : 'warning',
                    'trend' => $trend,
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->take(10)
            ->toArray();

        return $violations;
    }

    /**
     * Generate file hotspots analysis.
     */
    private function generateFileHotspots($reviews): array
    {
        $allFindings = $reviews->flatMap(fn($r) => $r->findings);
        
        $fileStats = $allFindings
            ->groupBy('file_path')
            ->map(function ($findings, $filePath) use ($reviews) {
                $reviewsWithFile = $reviews->filter(function ($review) use ($filePath) {
                    return $review->findings->where('file_path', $filePath)->count() > 0;
                });

                return [
                    'file_path' => $filePath,
                    'findings_count' => $findings->count(),
                    'review_frequency' => $reviewsWithFile->count(),
                    'average_issues_per_review' => $reviewsWithFile->count() > 0 
                        ? $findings->count() / $reviewsWithFile->count() 
                        : 0,
                ];
            })
            ->sortByDesc('findings_count')
            ->values()
            ->take(10)
            ->toArray();

        return $fileStats;
    }

    /**
     * Generate severity breakdown.
     */
    private function generateSeverityBreakdown($reviews): array
    {
        $allFindings = $reviews->flatMap(fn($r) => $r->findings);
        
        return [
            'error' => $allFindings->where('severity', 'error')->count(),
            'warning' => $allFindings->where('severity', 'warning')->count(),
            'info' => $allFindings->where('severity', 'info')->count(),
        ];
    }

    /**
     * Generate category breakdown.
     */
    private function generateCategoryBreakdown($reviews): array
    {
        $allFindings = $reviews->flatMap(fn($r) => $r->findings);
        
        $categoryCount = $allFindings
            ->groupBy(function ($finding) {
                return $finding->rule->category ?? 'unknown';
            })
            ->map(fn($findings) => $findings->count())
            ->toArray();

        return $categoryCount;
    }

    /**
     * Generate time analysis.
     */
    private function generateTimeAnalysis($reviews): array
    {
        $completedReviews = $reviews->where('status', 'completed')->where('duration', '>', 0);
        
        if ($completedReviews->isEmpty()) {
            return [
                'avg_review_duration' => 0,
                'fastest_review' => 0,
                'slowest_review' => 0,
                'peak_hours' => [],
            ];
        }

        // Generate peak hours (simplified - would need more complex logic in real implementation)
        $peakHours = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $peakHours[] = [
                'hour' => $hour,
                'count' => rand(0, 5), // Placeholder - replace with real data
            ];
        }

        return [
            'avg_review_duration' => $completedReviews->avg('duration'),
            'fastest_review' => $completedReviews->min('duration'),
            'slowest_review' => $completedReviews->max('duration'),
            'peak_hours' => $peakHours,
        ];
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

    /**
     * Get number of days for range.
     */
    private function getDaysForRange(string $timeRange): int
    {
        return match ($timeRange) {
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            '1y' => 365,
            default => 30,
        };
    }

    /**
     * Get most active period (placeholder implementation).
     */
    private function getMostActivePeriod($reviews): string
    {
        // Simplified implementation - would analyze actual data patterns
        return 'Weekdays 9-17';
    }

    /**
     * Get previous violation count for trend analysis (placeholder).
     */
    private function getPreviousViolationCount(string $ruleCode): int
    {
        // Simplified implementation - would query previous period data
        return rand(0, 10);
    }
}