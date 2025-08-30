<?php

namespace App\Services\SAS\Rules\PerformanceRules;

use App\Services\SAS\Rules\AbstractRule;

class InefficientDataStepRule extends AbstractRule
{
    public function getRuleCode(): string
    {
        return 'PF001';
    }

    public function getName(): string
    {
        return 'Inefficient DATA Step';
    }

    public function getCategory(): string
    {
        return 'performance';
    }

    public function getDefaultSeverity(): string
    {
        return 'warning';
    }

    public function getDescription(): string
    {
        return 'Identifies inefficient DATA step operations';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        $dataSteps = $ast['data_steps'];

        foreach ($dataSteps as $dataStep) {
            $stepContent = strtolower($dataStep['content']);
            
            // Check for unnecessary BY statement without SORT
            if (str_contains($stepContent, 'by ') && !str_contains($stepContent, 'sort')) {
                $findings[] = $this->createFinding(
                    $filePath,
                    $dataStep['line_number'],
                    'BY statement used without prior SORT - may cause inefficient processing',
                    'warning',
                    null,
                    'Ensure data is sorted before using BY statement, or use PROC SORT first'
                );
            }
            
            // Check for inefficient WHERE vs IF usage
            if (str_contains($stepContent, 'if ') && !str_contains($stepContent, 'where ')) {
                $ifCount = substr_count($stepContent, 'if ');
                if ($ifCount > 2) {
                    $findings[] = $this->createFinding(
                        $filePath,
                        $dataStep['line_number'],
                        'Multiple IF statements detected - consider using WHERE statement for better performance',
                        'info',
                        null,
                        'WHERE statements are processed before DATA step execution and are more efficient'
                    );
                }
            }
            
            // Check for unnecessary KEEP/DROP combinations
            if (str_contains($stepContent, 'keep ') && str_contains($stepContent, 'drop ')) {
                $findings[] = $this->createFinding(
                    $filePath,
                    $dataStep['line_number'],
                    'Both KEEP and DROP statements found - use only one for clarity and efficiency',
                    'warning',
                    null,
                    'Use either KEEP to specify variables to retain, or DROP to specify variables to exclude'
                );
            }
        }

        return $findings;
    }
}