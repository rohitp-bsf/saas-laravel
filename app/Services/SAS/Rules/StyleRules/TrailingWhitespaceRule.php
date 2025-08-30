<?php

namespace App\Services\SAS\Rules\StyleRules;

use App\Services\SAS\Rules\AbstractRule;

class TrailingWhitespaceRule extends AbstractRule
{
    public function getRuleCode(): string
    {
        return 'SF005';
    }

    public function getName(): string
    {
        return 'Trailing Whitespace';
    }

    public function getCategory(): string
    {
        return 'style';
    }

    public function getDefaultSeverity(): string
    {
        return 'info';
    }

    public function getDescription(): string
    {
        return 'Detects trailing whitespace at line endings';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        $lines = $ast['lines'];

        foreach ($lines as $lineNumber => $line) {
            if (preg_match('/\s+$/', $line)) {
                $findings[] = $this->createFinding(
                    $filePath,
                    $lineNumber + 1,
                    'Line has trailing whitespace',
                    'info',
                    strlen(rtrim($line)) + 1,
                    'Remove trailing spaces and tabs'
                );
            }
        }

        return $findings;
    }
}