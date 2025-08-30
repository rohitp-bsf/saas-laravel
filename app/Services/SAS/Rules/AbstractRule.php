<?php

namespace App\Services\SAS\Rules;

abstract class AbstractRule
{
    /**
     * Get the rule code (e.g., SF001, PF001).
     */
    abstract public function getRuleCode(): string;

    /**
     * Get the rule name.
     */
    abstract public function getName(): string;

    /**
     * Get the rule category.
     */
    abstract public function getCategory(): string;

    /**
     * Get the default severity.
     */
    abstract public function getDefaultSeverity(): string;

    /**
     * Get the rule description.
     */
    abstract public function getDescription(): string;

    /**
     * Analyze the given SAS code and return findings.
     */
    abstract public function analyze(string $filePath, string $content, array $ast): array;

    /**
     * Create a finding array.
     */
    protected function createFinding(
        string $filePath,
        int $lineNumber,
        string $message,
        string $severity = null,
        int $columnNumber = null,
        string $suggestion = null
    ): array {
        return [
            'file_path' => $filePath,
            'line_number' => $lineNumber,
            'column_number' => $columnNumber,
            'rule_code' => $this->getRuleCode(),
            'severity' => $severity ?? $this->getDefaultSeverity(),
            'message' => $message,
            'suggestion' => $suggestion,
        ];
    }

    /**
     * Check if a line is empty or contains only whitespace.
     */
    protected function isEmptyLine(string $line): bool
    {
        return trim($line) === '';
    }

    /**
     * Check if a line is a comment.
     */
    protected function isCommentLine(string $line): bool
    {
        $trimmed = trim($line);
        return str_starts_with($trimmed, '*') || 
               str_starts_with($trimmed, '/*') || 
               str_starts_with($trimmed, '//');
    }

    /**
     * Get indentation level of a line.
     */
    protected function getIndentationLevel(string $line): int
    {
        $indent = 0;
        $length = strlen($line);
        
        for ($i = 0; $i < $length; $i++) {
            if ($line[$i] === ' ') {
                $indent++;
            } elseif ($line[$i] === "\t") {
                $indent += 4; // Count tab as 4 spaces
            } else {
                break;
            }
        }
        
        return $indent;
    }

    /**
     * Check if indentation uses mixed tabs and spaces.
     */
    protected function hasMixedIndentation(string $line): bool
    {
        $leadingWhitespace = '';
        $length = strlen($line);
        
        for ($i = 0; $i < $length; $i++) {
            if ($line[$i] === ' ' || $line[$i] === "\t") {
                $leadingWhitespace .= $line[$i];
            } else {
                break;
            }
        }
        
        return str_contains($leadingWhitespace, ' ') && str_contains($leadingWhitespace, "\t");
    }

    /**
     * Check if a variable name follows naming conventions.
     */
    protected function isValidVariableName(string $name, string $convention = 'snake_case'): bool
    {
        switch ($convention) {
            case 'snake_case':
                return preg_match('/^[a-z][a-z0-9_]*$/', $name);
            case 'camelCase':
                return preg_match('/^[a-z][a-zA-Z0-9]*$/', $name);
            case 'PascalCase':
                return preg_match('/^[A-Z][a-zA-Z0-9]*$/', $name);
            default:
                return true;
        }
    }

    /**
     * Extract string literals from code.
     */
    protected function extractStringLiterals(string $content): array
    {
        $strings = [];
        
        // Match quoted strings
        preg_match_all('/["\']([^"\']*)["\']/', $content, $matches, PREG_OFFSET_CAPTURE);
        
        foreach ($matches[1] as $match) {
            $strings[] = [
                'value' => $match[0],
                'position' => $match[1],
            ];
        }
        
        return $strings;
    }

    /**
     * Check if code contains SQL injection vulnerabilities.
     */
    protected function hasSqlInjectionRisk(string $content): array
    {
        $risks = [];
        $lines = explode("\n", $content);
        
        foreach ($lines as $lineNumber => $line) {
            // Look for dynamic SQL construction patterns
            if (preg_match('/proc\s+sql/i', $line) && 
                (preg_match('/\|\||cat\(/i', $line) || preg_match('/\+\s*["\']/', $line))) {
                $risks[] = $lineNumber + 1;
            }
        }
        
        return $risks;
    }

    /**
     * Check for hardcoded credentials patterns.
     */
    protected function hasHardcodedCredentials(string $content): array
    {
        $credentials = [];
        $lines = explode("\n", $content);
        
        $patterns = [
            '/password\s*=\s*["\'][^"\']+["\']/i',
            '/pwd\s*=\s*["\'][^"\']+["\']/i',
            '/user\s*=\s*["\'][^"\']+["\']/i',
            '/username\s*=\s*["\'][^"\']+["\']/i',
            '/api[_-]?key\s*=\s*["\'][^"\']+["\']/i',
            '/secret\s*=\s*["\'][^"\']+["\']/i',
        ];
        
        foreach ($lines as $lineNumber => $line) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $line)) {\n                    $credentials[] = $lineNumber + 1;\n                    break;\n                }\n            }\n        }\n        \n        return array_unique($credentials);\n    }\n}