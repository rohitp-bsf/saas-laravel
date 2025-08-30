<?php

namespace App\Jobs;

use App\Models\Repository;
use App\Models\Review;
use App\Models\Finding;
use App\Services\GitProviderService;
use App\Services\SASAnalysisService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class ProcessCodeReviewJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $timeout = 300; // 5 minutes
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Repository $repository,
        public int $pullRequestNumber,
        public string $commitSha,
        public string $baseBranch,
        public string $headBranch
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('Starting code review job', [
                'repository' => $this->repository->full_name,
                'pr_number' => $this->pullRequestNumber,
                'commit_sha' => $this->commitSha,
            ]);

            // Create review record
            $review = $this->createReview();

            // Get Git provider service
            $gitService = new GitProviderService($this->repository->user, $this->repository->provider);

            // Update PR status to pending
            $gitService->updatePullRequestStatus(
                $this->repository,
                $this->commitSha,
                'pending',
                'SAS code review in progress...'
            );

            // Get changed files
            $changedFiles = $this->getChangedFiles($gitService);

            // Filter for SAS files
            $sasFiles = $this->filterSASFiles($changedFiles);

            if (empty($sasFiles)) {
                $this->completeReview($review, 'passed', 'No SAS files to review');
                return;
            }

            // Analyze SAS files
            $findings = $this->analyzeSASFiles($gitService, $sasFiles, $review);

            // Generate summary
            $summary = $this->generateSummary($sasFiles, $findings);

            // Determine overall result
            $overallResult = $this->determineOverallResult($summary);

            // Update review with results
            $review->update([
                'status' => 'completed',
                'overall_result' => $overallResult,
                'summary' => $summary,
                'completed_at' => now(),
            ]);

            // Post PR comment
            $this->postPRComment($gitService, $review, $summary, $findings);

            // Update PR status
            $status = $overallResult === 'passed' ? 'success' : 'failure';
            $description = $this->getStatusDescription($summary);
            
            $gitService->updatePullRequestStatus(
                $this->repository,
                $this->commitSha,
                $status,
                $description
            );

            Log::info('Code review job completed', [
                'repository' => $this->repository->full_name,
                'pr_number' => $this->pullRequestNumber,
                'result' => $overallResult,
                'findings_count' => count($findings),
            ]);

        } catch (Exception $e) {
            Log::error('Code review job failed', [
                'repository' => $this->repository->full_name,
                'pr_number' => $this->pullRequestNumber,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Update review status to failed
            if (isset($review)) {
                $review->update([
                    'status' => 'failed',
                    'completed_at' => now(),
                ]);
            }

            // Update PR status to error
            try {
                $gitService = new GitProviderService($this->repository->user, $this->repository->provider);
                $gitService->updatePullRequestStatus(
                    $this->repository,
                    $this->commitSha,
                    'error',
                    'SAS code review failed: ' . $e->getMessage()
                );
            } catch (Exception $statusError) {
                Log::error('Failed to update PR status after job failure', [
                    'error' => $statusError->getMessage(),
                ]);
            }

            throw $e;
        }
    }

    /**
     * Create a new review record.
     */
    private function createReview(): Review
    {
        return Review::create([
            'repository_id' => $this->repository->id,
            'pull_request_number' => $this->pullRequestNumber,
            'commit_sha' => $this->commitSha,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    /**
     * Get changed files from the pull request.
     */
    private function getChangedFiles(GitProviderService $gitService): array
    {
        // This would fetch the list of changed files in the PR
        // For now, return a mock list
        return [
            'src/analysis.sas',
            'src/data_processing.sas',
            'macros/utility.sas',
            'README.md', // Non-SAS file
        ];
    }

    /**
     * Filter for SAS files only.
     */
    private function filterSASFiles(array $files): array
    {
        return array_filter($files, function ($file) {
            return str_ends_with(strtolower($file), '.sas');
        });
    }

    /**
     * Analyze SAS files and create findings.
     */
    private function analyzeSASFiles(GitProviderService $gitService, array $sasFiles, Review $review): array
    {
        $allFindings = [];
        $analysisService = new SASAnalysisService($this->repository->configuration);

        foreach ($sasFiles as $file) {
            try {
                // Get file content
                $content = $gitService->getFileContent(
                    $this->repository,
                    $file,
                    $this->commitSha
                );

                // Analyze file
                $findings = $analysisService->analyzeFile($file, $content);

                // Store findings in database
                foreach ($findings as $finding) {
                    $findingModel = Finding::create([
                        'review_id' => $review->id,
                        'file_path' => $finding['file_path'],
                        'line_number' => $finding['line_number'],
                        'column_number' => $finding['column_number'] ?? null,
                        'rule_code' => $finding['rule_code'],
                        'severity' => $finding['severity'],
                        'message' => $finding['message'],
                        'suggestion' => $finding['suggestion'] ?? null,
                    ]);

                    $allFindings[] = $findingModel;
                }
            } catch (Exception $e) {
                Log::warning('Failed to analyze SAS file', [
                    'file' => $file,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $allFindings;
    }

    /**
     * Generate summary of the analysis.
     */
    private function generateSummary(array $sasFiles, array $findings): array
    {
        $errorCount = count(array_filter($findings, fn($f) => $f->severity === 'error'));
        $warningCount = count(array_filter($findings, fn($f) => $f->severity === 'warning'));
        $infoCount = count(array_filter($findings, fn($f) => $f->severity === 'info'));

        return [
            'total_files' => count($sasFiles),
            'files_analyzed' => count($sasFiles),
            'total_findings' => count($findings),
            'error_count' => $errorCount,
            'warning_count' => $warningCount,
            'info_count' => $infoCount,
        ];
    }

    /**
     * Determine overall result based on configuration thresholds.
     */
    private function determineOverallResult(array $summary): string
    {
        $config = $this->repository->configuration;
        
        if (!$config) {
            return 'passed';
        }

        $thresholds = $config->thresholds;
        $maxErrors = $thresholds['max_errors'] ?? 0;
        $maxWarnings = $thresholds['max_warnings'] ?? 5;

        if ($summary['error_count'] > $maxErrors) {
            return 'failed';
        }

        if ($summary['warning_count'] > $maxWarnings) {
            return 'warning';
        }

        return 'passed';
    }

    /**
     * Post comment on the pull request.
     */
    private function postPRComment(GitProviderService $gitService, Review $review, array $summary, array $findings): void
    {
        $comment = $this->generatePRComment($summary, $findings);
        
        $gitService->postPullRequestComment(
            $this->repository,
            $this->pullRequestNumber,
            $comment
        );
    }

    /**
     * Generate PR comment content.
     */
    private function generatePRComment(array $summary, array $findings): string
    {
        $comment = "## 🔍 IntelliReview Results\n\n";
        
        // Summary
        $comment .= "### Summary\n";
        $comment .= "- **Files analyzed:** {$summary['files_analyzed']}\n";
        $comment .= "- **Total findings:** {$summary['total_findings']}\n";
        $comment .= "- **Errors:** {$summary['error_count']}\n";
        $comment .= "- **Warnings:** {$summary['warning_count']}\n";
        $comment .= "- **Info:** {$summary['info_count']}\n\n";

        // Findings details
        if (!empty($findings)) {
            $comment .= "### Findings\n\n";
            
            $groupedFindings = collect($findings)->groupBy('file_path');
            
            foreach ($groupedFindings as $filePath => $fileFindings) {
                $comment .= "#### 📄 `{$filePath}`\n\n";
                
                foreach ($fileFindings as $finding) {
                    $icon = match ($finding->severity) {
                        'error' => '❌',
                        'warning' => '⚠️',
                        'info' => 'ℹ️',
                        default => '📍',
                    };
                    
                    $comment .= "{$icon} **Line {$finding->line_number}** ({$finding->rule_code}): {$finding->message}\n";
                    
                    if ($finding->suggestion) {
                        $comment .= "   💡 *Suggestion: {$finding->suggestion}*\n";
                    }
                    
                    $comment .= "\n";
                }
            }
        } else {
            $comment .= "### ✅ No issues found\n\n";
            $comment .= "Great job! Your SAS code follows all the configured rules.\n\n";
        }

        $comment .= "---\n";
        $comment .= "*This review was automatically generated by IntelliReview.*";

        return $comment;
    }

    /**
     * Get status description for PR status check.
     */
    private function getStatusDescription(array $summary): string
    {
        if ($summary['total_findings'] === 0) {
            return 'No issues found in SAS code';
        }

        $parts = [];
        if ($summary['error_count'] > 0) {
            $parts[] = "{$summary['error_count']} error(s)";
        }
        if ($summary['warning_count'] > 0) {
            $parts[] = "{$summary['warning_count']} warning(s)";
        }
        if ($summary['info_count'] > 0) {
            $parts[] = "{$summary['info_count']} info";
        }

        return 'Found ' . implode(', ', $parts);
    }

    /**
     * Complete review with a simple result.
     */
    private function completeReview(Review $review, string $result, string $message): void
    {
        $review->update([
            'status' => 'completed',
            'overall_result' => $result,
            'summary' => [
                'total_files' => 0,
                'files_analyzed' => 0,
                'total_findings' => 0,
                'error_count' => 0,
                'warning_count' => 0,
                'info_count' => 0,
            ],
            'completed_at' => now(),
        ]);

        // Update PR status
        try {
            $gitService = new GitProviderService($this->repository->user, $this->repository->provider);
            $gitService->updatePullRequestStatus(
                $this->repository,
                $this->commitSha,
                'success',
                $message
            );
        } catch (Exception $e) {
            Log::warning('Failed to update PR status', ['error' => $e->getMessage()]);
        }
    }
}
