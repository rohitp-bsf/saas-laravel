<?php

namespace App\Services\SAS\Rules\StyleRules;

use App\Services\SAS\Rules\AbstractRule;

class MissingCommentsRule extends AbstractRule
{
    public function getRuleCode(): string
    {
        return 'SF003';
    }

    public function getName(): string
    {
        return 'Missing Comments';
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
        return 'Identifies complex logic without comments';
    }

    public function analyze(string $filePath, string $content, array $ast): array
    {
        $findings = [];
        $macros = $ast['macros'];

        // Check for macros without comments
        foreach ($macros as $macro) {
            $hasComment = false;
            $macroLines = explode("\n", $macro['content']);
            
            // Check if macro has any comments
            foreach ($macroLines as $line) {
                if ($this->isCommentLine($line)) {
                    $hasComment = true;
                    break;
                }
            }

            if (!$hasComment) {
                $findings[] = $this->createFinding(
                    $filePath,
                    $macro['line_number'],
                    "Macro '{$macro['name']}' lacks documentation comments",
                    'info',
                    null,
                    'Add comments to explain the macro\'s purpose and parameters'
                );
            }
        }

        // Check for complex data steps without comments
        $dataSteps = $ast['data_steps'];
        foreach ($dataSteps as $dataStep) {
            $complexity = $this->calculateComplexity($dataStep['content']);
            if ($complexity > 5) {
                $hasComment = false;
                $stepLines = explode("\n", $dataStep['content']);
                
                foreach ($stepLines as $line) {
                    if ($this->isCommentLine($line)) {
                        $hasComment = true;
                        break;
                    }
                }

                if (!$hasComment) {
                    $findings[] = $this->createFinding(
                        $filePath,
                        $dataStep['line_number'],
                        "Complex DATA step lacks explanatory comments (complexity: {$complexity})",
                        'info',
                        null,
                        'Add comments to explain complex logic and transformations'
                    );
                }
            }
        }

        return $findings;
    }

    /**
     * Calculate complexity score based on number of conditions, loops, etc.
     */
    private function calculateComplexity(string $content): int
    {
        $complexity = 0;
        
        // Count various complexity indicators
        $complexity += substr_count(strtolower($content), 'if ');
        $complexity += substr_count(strtolower($content), 'do ');
        $complexity += substr_count(strtolower($content), 'while ');
        $complexity += substr_count(strtolower($content), 'select ');
        $complexity += substr_count(strtolower($content), 'when ');
        
        return $complexity;
    }
}