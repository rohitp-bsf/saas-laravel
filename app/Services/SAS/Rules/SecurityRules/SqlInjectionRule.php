<?php

namespace App\Services\SAS\Rules\SecurityRules;

use App\Services\SAS\Rules\AbstractRule;

class SqlInjectionRule extends AbstractRule
{
    public function getRuleCode(): string
    {
        return 'SC002';
    }

    public function getName(): string
    {
        return 'SQL Injection Vulnerability';
    }

    public function getCategory(): string
    {
        return 'security';
    }

    public function getDefaultSeverity(): string
    {
        return 'error';
    }

    public function getDescription(): string
    {
        return 'Identifies potential SQL injection vulnerabilities';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        $vulnerableLines = $this->hasSqlInjectionRisk($content);

        foreach ($vulnerableLines as $lineNumber) {
            $findings[] = $this->createFinding(
                $filePath,
                $lineNumber,
                'Potential SQL injection vulnerability in dynamic SQL construction',
                'error',
                null,
                'Use parameterized queries or properly escape user input before concatenating into SQL strings'
            );
        }

        // Additional check for PROC SQL with user input
        $lines = $ast['lines'];
        foreach ($lines as $lineNumber => $line) {
            $lowerLine = strtolower($line);
            
            if (str_contains($lowerLine, 'proc sql') || str_contains($lowerLine, 'execute(')) {
                // Check for potential user input variables
                if (preg_match('/&\w+/', $line)) {
                    $findings[] = $this->createFinding(
                        $filePath,
                        $lineNumber + 1,
                        'Macro variable used in SQL statement - validate input to prevent injection',
                        'warning',
                        null,
                        'Ensure macro variables are properly validated and sanitized before use in SQL'
                    );
                }
            }
        }

        return $findings;
    }
}