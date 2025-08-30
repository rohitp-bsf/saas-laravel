<?php

namespace App\Services\SAS\Rules\StyleRules;

use App\Services\SAS\Rules\AbstractRule;

class LineLengthRule extends AbstractRule
{
    private int $maxLength = 120;

    public function getRuleCode(): string
    {
        return 'SF004';
    }

    public function getName(): string
    {
        return 'Line Length Limit';
    }

    public function getCategory(): string
    {
        return 'style';
    }

    public function getDefaultSeverity(): string
    {
        return 'warning';
    }

    public function getDescription(): string
    {
        return 'Warns when lines exceed maximum length';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        $lines = $ast['lines'];

        foreach ($lines as $lineNumber => $line) {
            if (strlen($line) > $this->maxLength) {
                $findings[] = $this->createFinding(
                    $filePath,
                    $lineNumber + 1,
                    "Line length ({" . strlen($line) . "}) exceeds maximum of {$this->maxLength} characters",
                    'warning',
                    $this->maxLength + 1,
                    'Break long lines into multiple lines for better readability'
                );
            }
        }

        return $findings;
    }
}