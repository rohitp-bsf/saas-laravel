<?php

namespace App\Services\SAS\Rules\StyleRules;

use App\Services\SAS\Rules\AbstractRule;

class VariableNamingRule extends AbstractRule
{
    public function getRuleCode(): string
    {
        return 'SF002';
    }

    public function getName(): string
    {
        return 'Variable Naming Convention';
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
        return 'Enforces consistent variable naming conventions';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        $variables = $ast['variables'];

        foreach ($variables as $variable) {
            if (!$this->isValidVariableName($variable['name'], 'snake_case')) {
                $findings[] = $this->createFinding(
                    $filePath,
                    $variable['line_number'],
                    "Variable '{$variable['name']}' does not follow snake_case naming convention",
                    'warning',
                    null,
                    'Use lowercase letters and underscores (e.g., my_variable_name)'
                );
            }
        }

        return $findings;
    }
}