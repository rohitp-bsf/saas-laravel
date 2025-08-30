<?php

namespace App\Services\SAS\Rules\PerformanceRules;

use App\Services\SAS\Rules\AbstractRule;

class RedundantProcRule extends AbstractRule
{
    public function getRuleCode(): string
    {
        return 'PF002';
    }

    public function getName(): string
    {
        return 'Redundant PROC Statements';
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
        return 'Detects redundant or duplicate PROC statements';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        $procSteps = $ast['proc_steps'];
        
        // Group procedures by type and dataset
        $procGroups = [];
        foreach ($procSteps as $proc) {
            $key = $proc['procedure'];
            if (!isset($procGroups[$key])) {
                $procGroups[$key] = [];
            }
            $procGroups[$key][] = $proc;
        }
        
        // Check for duplicate PROC SORT operations
        if (isset($procGroups['sort']) && count($procGroups['sort']) > 1) {
            foreach ($procGroups['sort'] as $index => $proc) {
                if ($index > 0) { // Skip first occurrence
                    $findings[] = $this->createFinding(
                        $filePath,
                        $proc['line_number'],
                        'Multiple PROC SORT operations detected - consider consolidating',
                        'warning',
                        null,
                        'Combine multiple sorts or use BY statement processing instead'
                    );
                }
            }
        }
        
        // Check for unnecessary PROC PRINT after PROC CONTENTS
        $hasContents = isset($procGroups['contents']);
        $hasPrint = isset($procGroups['print']);
        
        if ($hasContents && $hasPrint) {
            $contentsLine = $procGroups['contents'][0]['line_number'];
            $printLine = $procGroups['print'][0]['line_number'];
            
            if ($printLine > $contentsLine && ($printLine - $contentsLine) < 10) {
                $findings[] = $this->createFinding(
                    $filePath,
                    $printLine,
                    'PROC PRINT after PROC CONTENTS may be redundant',
                    'info',
                    null,
                    'PROC CONTENTS provides structure information; PROC PRINT shows data - ensure both are needed'
                );
            }
        }

        return $findings;
    }
}