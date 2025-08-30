<?php

namespace App\Services;

use App\Models\Review;
use App\Models\Finding;
use App\Models\Repository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ReportService
{
    /**
     * Generate a comprehensive report for a review.
     */
    public function generateReport(Review $review): array
    {
        $findings = $review->findings;
        
        return [
            'review_id' => $review->id,
            'repository' => $review->repository->full_name,
            'pull_request_number' => $review->pull_request_number,
            'commit_sha' => $review->commit_sha,
            'status' => $review->status,
            'overall_result' => $review->overall_result,
            'started_at' => $review->started_at?->toISOString(),
            'completed_at' => $review->completed_at?->toISOString(),
            'duration' => $review->duration,
            'summary' => $review->summary,
            'findings' => $this->formatFindings($findings),
            'statistics' => $this->generateStatistics($findings),
            'rule_violations' => $this->generateRuleViolationSummary($findings),
            'file_analysis' => $this->generateFileAnalysis($findings),
        ];
    }

    /**
     * Generate a detailed HTML report.
     */
    public function generateHtmlReport(Review $review): string
    {
        $report = $this->generateReport($review);
        
        $html = $this->renderHtmlTemplate($report);
        
        // Store the report
        $filename = "reports/review_{$review->id}_{$review->commit_sha}.html";
        Storage::put($filename, $html);
        
        return $filename;
    }

    /**
     * Generate a PDF report.
     */
    public function generatePdfReport(Review $review): string
    {
        // For now, we'll generate HTML and return the path
        // In a real implementation, you would use a library like DomPDF
        return $this->generateHtmlReport($review);
    }

    /**
     * Generate a JSON report.
     */
    public function generateJsonReport(Review $review): string
    {
        $report = $this->generateReport($review);
        
        $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        
        // Store the report
        $filename = "reports/review_{$review->id}_{$review->commit_sha}.json";
        Storage::put($filename, $json);
        
        return $filename;
    }

    /**
     * Generate pull request comment content.
     */
    public function generatePRComment(Review $review): string
    {
        $findings = $review->findings;
        $summary = $review->summary;
        
        $comment = "## 🔍 IntelliReview Results\n\n";
        
        // Add review status badge
        $statusEmoji = match ($review->overall_result) {
            'passed' => '✅',
            'failed' => '❌',
            'warning' => '⚠️',
            default => '🔄',
        };
        
        $comment .= "{$statusEmoji} **Status:** {$review->overall_result}\n\n";
        
        // Add summary
        if ($summary) {
            $comment .= "### 📊 Summary\n";
            $comment .= "- **Files analyzed:** {$summary['files_analyzed']}\n";
            $comment .= "- **Total findings:** {$summary['total_findings']}\n";
            $comment .= "- **Errors:** {$summary['error_count']} 🔴\n";
            $comment .= "- **Warnings:** {$summary['warning_count']} 🟡\n";
            $comment .= "- **Info:** {$summary['info_count']} 🔵\n\n";
        }
        
        // Add findings by file
        if ($findings->count() > 0) {
            $comment .= "### 📝 Findings\n\n";
            
            $findingsByFile = $findings->groupBy('file_path');
            
            foreach ($findingsByFile as $filePath => $fileFindings) {
                $comment .= "#### 📄 `{$filePath}`\n\n";
                
                foreach ($fileFindings as $finding) {
                    $icon = match ($finding->severity) {
                        'error' => '🔴',
                        'warning' => '🟡',
                        'info' => '🔵',
                        default => '📌',
                    };
                    
                    $comment .= "{$icon} **Line {$finding->line_number}** ({$finding->rule_code}): {$finding->message}\n";
                    
                    if ($finding->suggestion) {
                        $comment .= "   💡 *Suggestion: {$finding->suggestion}*\n";
                    }
                    
                    $comment .= "\n";
                }
            }
        } else {
            $comment .= "### ✅ No Issues Found\n\n";
            $comment .= "Great job! Your SAS code follows all the configured rules.\n\n";
        }
        
        // Add rule violations summary
        if ($findings->count() > 0) {
            $comment .= "### 📋 Rule Violations Summary\n\n";
            $ruleViolations = $this->generateRuleViolationSummary($findings);
            
            foreach ($ruleViolations as $rule) {
                $comment .= "- **{$rule['rule_code']}** ({$rule['rule_name']}): {$rule['count']} violation(s)\n";
            }
            
            $comment .= "\n";
        }
        
        // Add footer
        $comment .= "---\n";
        $comment .= "*This review was automatically generated by IntelliReview.*\n";
        $comment .= "*Review ID: {$review->id} | Commit: {$review->commit_sha}*";
        
        return $comment;
    }

    /**
     * Generate inline PR comments for specific findings.
     */
    public function generateInlineComments(Review $review): array
    {
        $comments = [];
        $findings = $review->findings;
        
        foreach ($findings as $finding) {
            // Only create inline comments for errors and warnings
            if (in_array($finding->severity, ['error', 'warning'])) {
                $comments[] = [
                    'path' => $finding->file_path,
                    'line' => $finding->line_number,
                    'body' => $this->formatInlineComment($finding),
                ];
            }
        }
        
        return $comments;
    }

    /**
     * Generate repository statistics.
     */
    public function generateRepositoryStatistics(Repository $repository): array
    {
        $reviews = $repository->reviews()->with('findings')->get();
        
        if ($reviews->isEmpty()) {
            return [
                'total_reviews' => 0,
                'avg_findings_per_review' => 0,
                'most_common_violations' => [],
                'trend_data' => [],
            ];
        }
        
        $totalFindings = $reviews->sum(fn($r) => $r->findings->count());
        $avgFindings = $totalFindings / $reviews->count();
        
        // Most common rule violations
        $allFindings = $reviews->flatMap(fn($r) => $r->findings);
        $violationCounts = $allFindings->groupBy('rule_code')
            ->map(fn($findings) => $findings->count())
            ->sortDesc()
            ->take(10);
        
        // Trend data (last 30 days)
        $trendData = $reviews->where('created_at', '>=', now()->subDays(30))
            ->groupBy(fn($r) => $r->created_at->format('Y-m-d'))
            ->map(fn($dayReviews) => [
                'date' => $dayReviews->first()->created_at->format('Y-m-d'),
                'reviews' => $dayReviews->count(),
                'findings' => $dayReviews->sum(fn($r) => $r->findings->count()),
                'avg_findings' => $dayReviews->avg(fn($r) => $r->findings->count()),
            ])
            ->values();
        
        return [
            'total_reviews' => $reviews->count(),
            'avg_findings_per_review' => round($avgFindings, 2),
            'most_common_violations' => $violationCounts->toArray(),
            'trend_data' => $trendData->toArray(),
            'success_rate' => $reviews->where('overall_result', 'passed')->count() / $reviews->count() * 100,
        ];
    }

    /**
     * Format findings for report output.
     */
    private function formatFindings(Collection $findings): array
    {
        return $findings->map(function ($finding) {
            return [
                'id' => $finding->id,
                'file_path' => $finding->file_path,
                'line_number' => $finding->line_number,
                'column_number' => $finding->column_number,
                'rule_code' => $finding->rule_code,
                'rule_name' => $finding->rule ? $finding->rule->name : 'Unknown Rule',
                'severity' => $finding->severity,
                'message' => $finding->message,
                'suggestion' => $finding->suggestion,
            ];
        })->toArray();
    }

    /**
     * Generate statistics from findings.
     */
    private function generateStatistics(Collection $findings): array
    {
        $stats = [
            'total_findings' => $findings->count(),
            'by_severity' => [],
            'by_category' => [],
            'by_file' => [],
        ];
        
        // Group by severity
        $stats['by_severity'] = $findings->groupBy('severity')
            ->map(fn($group) => $group->count())
            ->toArray();
        
        // Group by file
        $stats['by_file'] = $findings->groupBy('file_path')
            ->map(fn($group) => $group->count())
            ->sortDesc()
            ->toArray();
        
        // Group by rule category
        $stats['by_category'] = $findings->groupBy(function ($finding) {
            return $finding->rule ? $finding->rule->category : 'unknown';
        })->map(fn($group) => $group->count())
        ->toArray();
        
        return $stats;
    }

    /**
     * Generate rule violation summary.
     */
    private function generateRuleViolationSummary(Collection $findings): array
    {
        return $findings->groupBy('rule_code')
            ->map(function ($ruleFindings, $ruleCode) {
                $firstFinding = $ruleFindings->first();
                return [
                    'rule_code' => $ruleCode,
                    'rule_name' => $firstFinding->rule ? $firstFinding->rule->name : 'Unknown Rule',
                    'count' => $ruleFindings->count(),
                    'severity' => $firstFinding->severity,
                    'files_affected' => $ruleFindings->pluck('file_path')->unique()->count(),
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->toArray();
    }

    /**
     * Generate file-by-file analysis.
     */
    private function generateFileAnalysis(Collection $findings): array
    {
        return $findings->groupBy('file_path')
            ->map(function ($fileFindings, $filePath) {
                $severityCounts = $fileFindings->groupBy('severity')
                    ->map(fn($group) => $group->count())
                    ->toArray();
                
                return [
                    'file_path' => $filePath,
                    'total_findings' => $fileFindings->count(),
                    'severity_breakdown' => $severityCounts,
                    'rules_violated' => $fileFindings->pluck('rule_code')->unique()->values()->toArray(),
                ];
            })
            ->sortByDesc('total_findings')
            ->values()
            ->toArray();
    }

    /**
     * Format inline comment for a finding.
     */
    private function formatInlineComment(Finding $finding): string
    {
        $icon = match ($finding->severity) {
            'error' => '🔴',
            'warning' => '⚠️',
            'info' => 'ℹ️',
            default => '📌',
        };
        
        $comment = "{$icon} **{$finding->rule_code}**: {$finding->message}";
        
        if ($finding->suggestion) {
            $comment .= "\n\n💡 **Suggestion:** {$finding->suggestion}";
        }
        
        if ($finding->rule) {
            $comment .= "\n\n📋 **Rule:** {$finding->rule->name}";
        }
        
        return $comment;
    }

    /**
     * Render HTML template for report.
     */
    private function renderHtmlTemplate(array $report): string
    {
        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IntelliReview Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
        .header { background: #f4f4f4; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
        .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .summary-card { background: #fff; padding: 15px; border: 1px solid #ddd; border-radius: 5px; text-align: center; }
        .finding { background: #f9f9f9; padding: 15px; margin-bottom: 10px; border-radius: 5px; border-left: 4px solid #ddd; }
        .finding.error { border-left-color: #d32f2f; }
        .finding.warning { border-left-color: #f57c00; }
        .finding.info { border-left-color: #1976d2; }
        .file-section { margin-bottom: 30px; }
        .file-header { background: #e3f2fd; padding: 10px; border-radius: 5px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f5f5f5; }
    </style>
</head>
<body>';
        
        $html .= '<div class="header">';
        $html .= '<h1>🔍 IntelliReview Report</h1>';
        $html .= '<p><strong>Repository:</strong> ' . htmlspecialchars($report['repository']) . '</p>';
        $html .= '<p><strong>Pull Request:</strong> #' . $report['pull_request_number'] . '</p>';
        $html .= '<p><strong>Commit:</strong> ' . htmlspecialchars($report['commit_sha']) . '</p>';
        $html .= '<p><strong>Status:</strong> ' . ucfirst($report['overall_result']) . '</p>';
        $html .= '</div>';
        
        // Summary cards
        if ($report['summary']) {
            $html .= '<div class="summary">';
            $html .= '<div class="summary-card"><h3>' . $report['summary']['files_analyzed'] . '</h3><p>Files Analyzed</p></div>';
            $html .= '<div class="summary-card"><h3>' . $report['summary']['total_findings'] . '</h3><p>Total Findings</p></div>';
            $html .= '<div class="summary-card"><h3>' . $report['summary']['error_count'] . '</h3><p>Errors</p></div>';
            $html .= '<div class="summary-card"><h3>' . $report['summary']['warning_count'] . '</h3><p>Warnings</p></div>';
            $html .= '</div>';
        }
        
        // Findings by file
        if (!empty($report['findings'])) {
            $findingsByFile = collect($report['findings'])->groupBy('file_path');
            
            foreach ($findingsByFile as $filePath => $findings) {
                $html .= '<div class="file-section">';
                $html .= '<div class="file-header">📄 ' . htmlspecialchars($filePath) . '</div>';
                
                foreach ($findings as $finding) {
                    $html .= '<div class="finding ' . $finding['severity'] . '">';
                    $html .= '<strong>Line ' . $finding['line_number'] . '</strong> (' . $finding['rule_code'] . '): ';
                    $html .= htmlspecialchars($finding['message']);
                    
                    if ($finding['suggestion']) {
                        $html .= '<br><em>💡 Suggestion: ' . htmlspecialchars($finding['suggestion']) . '</em>';
                    }
                    
                    $html .= '</div>';
                }
                
                $html .= '</div>';
            }
        }
        
        $html .= '<footer style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #666;">';
        $html .= '<p>Generated by IntelliReview on ' . now()->format('Y-m-d H:i:s') . '</p>';
        $html .= '</footer>';
        
        $html .= '</body></html>';
        
        return $html;
    }
}
