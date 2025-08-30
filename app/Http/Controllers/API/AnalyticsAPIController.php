<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Models\Review;
use App\Models\Finding;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AnalyticsAPIController extends Controller
{
    /**
     * Get comprehensive analytics for a repository.
     */
    public function show(Repository $repository, Request $request): JsonResponse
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
            'quality_metrics' => $this->generateQualityMetrics($reviews),
        ];

        return response()->json($analytics);
    }

    /**
     * Get trend data for analytics charts.
     */
    public function trends(Repository $repository, Request $request): JsonResponse
    {
        $this->authorize('view', $repository);

        $timeRange = $request->get('time_range', '30d');
        $startDate = $this->getStartDate($timeRange);

        $reviews = $repository->reviews()
            ->with(['findings'])
            ->where('created_at', '>=', $startDate)
            ->get();

        $trendData = $this->generateTrendData($reviews, $timeRange);

        return response()->json([
            'trend_data' => $trendData,
            'time_range' => $timeRange,
            'total_data_points' => count($trendData),
        ]);
    }

    /**
     * Get rule violations analytics.
     */
    public function violations(Repository $repository, Request $request): JsonResponse
    {
        $this->authorize('view', $repository);

        $timeRange = $request->get('time_range', '30d');
        $startDate = $this->getStartDate($timeRange);

        $reviews = $repository->reviews()
            ->with(['findings'])
            ->where('created_at', '>=', $startDate)
            ->get();

        $violations = $this->generateRuleViolations($reviews);

        return response()->json([
            'violations' => $violations,
            'time_range' => $timeRange,
            'total_violations' => collect($violations)->sum('count'),
        ]);
    }

    /**
     * Get file hotspots analytics.
     */
    public function hotspots(Repository $repository, Request $request): JsonResponse
    {
        $this->authorize('view', $repository);

        $timeRange = $request->get('time_range', '30d');
        $startDate = $this->getStartDate($timeRange);

        $reviews = $repository->reviews()
            ->with(['findings'])
            ->where('created_at', '>=', $startDate)
            ->get();

        $hotspots = $this->generateFileHotspots($reviews);

        return response()->json([
            'hotspots' => $hotspots,
            'time_range' => $timeRange,
            'total_files' => count($hotspots),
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
                'avg_duration' => $dayReviews->where('duration', '>', 0)->avg('duration') ?? 0,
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
                    'percentage' => $allFindings->count() > 0 ? ($currentCount / $allFindings->count()) * 100 : 0,
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->take(15)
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

                $severityBreakdown = $findings->groupBy('severity')->map(fn($f) => $f->count())->toArray();

                return [
                    'file_path' => $filePath,
                    'findings_count' => $findings->count(),
                    'review_frequency' => $reviewsWithFile->count(),
                    'average_issues_per_review' => $reviewsWithFile->count() > 0 
                        ? $findings->count() / $reviewsWithFile->count() 
                        : 0,
                    'severity_breakdown' => $severityBreakdown,
                    'risk_score' => $this->calculateRiskScore($findings),
                ];
            })
            ->sortByDesc('risk_score')
            ->values()
            ->take(15)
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
                'efficiency_score' => 0,
            ];
        }

        // Generate peak hours analysis
        $peakHours = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $hourCount = $completedReviews->filter(function ($review) use ($hour) {
                return $review->created_at->hour === $hour;
            })->count();
            
            $peakHours[] = [
                'hour' => $hour,
                'count' => $hourCount,
            ];
        }

        $avgDuration = $completedReviews->avg('duration');
        $efficiencyScore = $avgDuration > 0 ? min(100, (300 / $avgDuration) * 100) : 0; // 5 minutes as ideal

        return [
            'avg_review_duration' => $avgDuration,
            'fastest_review' => $completedReviews->min('duration'),
            'slowest_review' => $completedReviews->max('duration'),
            'peak_hours' => $peakHours,
            'efficiency_score' => $efficiencyScore,
        ];
    }

    /**
     * Generate quality metrics.
     */
    private function generateQualityMetrics($reviews): array
    {
        $totalReviews = $reviews->count();
        $passedReviews = $reviews->where('overall_result', 'passed')->count();
        $failedReviews = $reviews->where('overall_result', 'failed')->count();
        $allFindings = $reviews->flatMap(fn($r) => $r->findings);

        $codeQualityScore = 0;
        if ($totalReviews > 0) {
            $passRate = $passedReviews / $totalReviews;
            $avgFindingsPerReview = $allFindings->count() / $totalReviews;
            $errorRate = $allFindings->where('severity', 'error')->count() / max(1, $allFindings->count());
            
            // Calculate a composite quality score (0-100)
            $codeQualityScore = (
                ($passRate * 40) + // Pass rate weight: 40%
                (max(0, (1 - $avgFindingsPerReview / 10)) * 30) + // Findings weight: 30%
                (max(0, (1 - $errorRate)) * 30) // Error rate weight: 30%
            ) * 100;
        }

        return [
            'code_quality_score' => round($codeQualityScore, 1),
            'technical_debt_ratio' => $this->calculateTechnicalDebtRatio($allFindings),
            'maintainability_index' => $this->calculateMaintainabilityIndex($reviews),
            'consistency_score' => $this->calculateConsistencyScore($reviews),
        ];
    }

    /**
     * Calculate risk score for a file.
     */
    private function calculateRiskScore($findings): float
    {
        $errorWeight = 3;
        $warningWeight = 2;
        $infoWeight = 1;

        $score = 0;
        $score += $findings->where('severity', 'error')->count() * $errorWeight;
        $score += $findings->where('severity', 'warning')->count() * $warningWeight;
        $score += $findings->where('severity', 'info')->count() * $infoWeight;

        return $score;
    }

    /**
     * Calculate technical debt ratio.
     */
    private function calculateTechnicalDebtRatio($findings): float
    {
        $totalFindings = $findings->count();
        if ($totalFindings === 0) return 0;

        $debtFindings = $findings->whereIn('severity', ['error', 'warning'])->count();
        return ($debtFindings / $totalFindings) * 100;
    }

    /**
     * Calculate maintainability index.
     */
    private function calculateMaintainabilityIndex($reviews): float
    {
        // Simplified maintainability calculation
        $totalReviews = $reviews->count();
        if ($totalReviews === 0) return 100;

        $passRate = $reviews->where('overall_result', 'passed')->count() / $totalReviews;
        $avgFindings = $reviews->sum(fn($r) => $r->findings->count()) / $totalReviews;

        return max(0, min(100, (100 * $passRate) - ($avgFindings * 2)));
    }

    /**
     * Calculate consistency score.
     */
    private function calculateConsistencyScore($reviews): float
    {
        // Simplified consistency calculation based on finding patterns
        $allFindings = $reviews->flatMap(fn($r) => $r->findings);
        $totalFindings = $allFindings->count();
        
        if ($totalFindings === 0) return 100;

        $styleFindings = $allFindings->filter(function ($finding) {
            return strpos(strtolower($finding->rule->category ?? ''), 'style') !== false;
        })->count();

        $consistencyRatio = 1 - ($styleFindings / $totalFindings);
        return $consistencyRatio * 100;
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
        // Analyze review creation patterns
        $hourCounts = $reviews->groupBy(function ($review) {
            return $review->created_at->hour;
        })->map(fn($group) => $group->count());

        $peakHour = $hourCounts->keys()->sortByDesc(fn($hour) => $hourCounts[$hour])->first();
        
        if ($peakHour !== null) {
            return sprintf('Peak activity: %02d:00-%02d:00', $peakHour, ($peakHour + 1) % 24);
        }

        return 'No clear pattern';
    }

    /**
     * Get previous violation count for trend analysis (placeholder).
     */
    private function getPreviousViolationCount(string $ruleCode): int
    {
        // In a real implementation, this would query the previous time period
        return rand(0, 10);
    }
}