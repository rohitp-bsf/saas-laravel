<?php

namespace App\Services\SAS\Rules\StyleRules;

use App\Services\SAS\Rules\AbstractRule;

class InconsistentIndentationRule extends AbstractRule
{
    public function getRuleCode(): string
    {
        return 'SF001';
    }

    public function getName(): string
    {
        return 'Inconsistent Indentation';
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
        return 'Detects inconsistent indentation (mixed tabs/spaces)';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        $lines = $ast['lines'];

        foreach ($lines as $lineNumber => $line) {
            if ($this->isEmptyLine($line) || $this->isCommentLine($line)) {
                continue;
            }

            if ($this->hasMixedIndentation($line)) {
                $findings[] = $this->createFinding(
                    $filePath,
                    $lineNumber + 1,
                    'Mixed tabs and spaces in indentation',
                    'warning',
                    1,
                    'Use consistent indentation (either tabs or spaces, not both)'
                );
            }
        }

        return $findings;
    }
}