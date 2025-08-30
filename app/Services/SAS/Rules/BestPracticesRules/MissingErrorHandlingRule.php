<?php

namespace App\Services\SAS\Rules\BestPracticesRules;

use App\Services\SAS\Rules\AbstractRule;

class MissingErrorHandlingRule extends AbstractRule
{
    public function getRuleCode(): string
    {
        return 'BP003';
    }

    public function getName(): string
    {
        return 'Missing Error Handling';
    }

    public function getCategory(): string
    {
        return 'best_practices';
    }

    public function getDefaultSeverity(): string
    {
        return 'warning';
    }

    public function getDescription(): string
    {
        return 'Identifies code lacking proper error handling';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        
        // Check macros for error handling
        $macros = $ast['macros'];
        foreach ($macros as $macro) {
            $macroContent = strtolower($macro['content']);
            $hasErrorHandling = false;
            
            // Look for common error handling patterns
            $errorPatterns = [
                'if &syserr', 
                '%if &syserr', 
                'if &sqlrc', 
                '%if &sqlrc',
                'if _error_',
                '%if &sysrc'
            ];
            
            foreach ($errorPatterns as $pattern) {
                if (str_contains($macroContent, $pattern)) {
                    $hasErrorHandling = true;
                    break;
                }
            }
            
            if (!$hasErrorHandling && strlen($macro['body']) > 200) {
                $findings[] = $this->createFinding(
                    $filePath,
                    $macro['line_number'],
                    "Macro '{$macro['name']}' lacks error handling",
                    'warning',
                    null,
                    'Add error checking using &SYSERR, &SQLRC, or other appropriate error variables'
                );
            }
        }
        
        // Check PROC SQL statements for error handling
        $procSteps = $ast['proc_steps'];
        foreach ($procSteps as $proc) {
            if ($proc['procedure'] === 'sql') {
                $procContent = strtolower($proc['content']);
                
                if (!str_contains($procContent, '&sqlrc') && !str_contains($procContent, '&syserr')) {
                    $findings[] = $this->createFinding(
                        $filePath,
                        $proc['line_number'],
                        'PROC SQL statement lacks error handling',
                        'info',
                        null,
                        'Check &SQLRC after SQL operations to handle potential errors'
                    );
                }
            }
        }

        return $findings;
    }
}