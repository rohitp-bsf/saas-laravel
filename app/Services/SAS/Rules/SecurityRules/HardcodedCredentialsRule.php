<?php

namespace App\Services\SAS\Rules\SecurityRules;

use App\Services\SAS\Rules\AbstractRule;

class HardcodedCredentialsRule extends AbstractRule
{
    public function getRuleCode(): string
    {
        return 'SC001';
    }

    public function getName(): string
    {
        return 'Hardcoded Credentials';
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
        return 'Detects hardcoded passwords or credentials';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        $credentialLines = $this->hasHardcodedCredentials($content);

        foreach ($credentialLines as $lineNumber) {
            $findings[] = $this->createFinding(
                $filePath,
                $lineNumber,
                'Hardcoded credentials detected in source code',
                'error',
                null,
                'Use environment variables, configuration files, or secure credential storage instead'
            );
        }

        return $findings;
    }
}