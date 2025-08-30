<?php

namespace App\Services;

use App\Models\Configuration;
use App\Models\Rule;
use App\Services\SAS\Parsers\SASParser;
use App\Services\SAS\Rules\AbstractRule;
use App\Services\SAS\Rules\StyleRules\InconsistentIndentationRule;
use App\Services\SAS\Rules\StyleRules\VariableNamingRule;
use App\Services\SAS\Rules\StyleRules\MissingCommentsRule;
use App\Services\SAS\Rules\StyleRules\LineLengthRule;
use App\Services\SAS\Rules\StyleRules\TrailingWhitespaceRule;
use App\Services\SAS\Rules\PerformanceRules\InefficientDataStepRule;
use App\Services\SAS\Rules\PerformanceRules\RedundantProcRule;
use App\Services\SAS\Rules\SecurityRules\HardcodedCredentialsRule;
use App\Services\SAS\Rules\SecurityRules\SqlInjectionRule;
use App\Services\SAS\Rules\BestPracticesRules\MissingErrorHandlingRule;

class SASAnalysisService
{
    private array $rules = [];
    private SASParser $parser;
    private ?Configuration $configuration;

    public function __construct(?Configuration $configuration = null)
    {
        $this->configuration = $configuration;
        $this->parser = new SASParser();
        $this->initializeRules();
    }

    /**
     * Analyze a SAS file and return findings.
     */
    public function analyzeFile(string $filePath, string $content): array
    {
        $findings = [];
        
        // Parse the SAS code
        $ast = $this->parser->parse($content);
        
        // Apply each rule
        foreach ($this->rules as $rule) {
            if ($this->isRuleEnabled($rule->getRuleCode())) {
                $ruleFindings = $rule->analyze($filePath, $content, $ast);
                $findings = array_merge($findings, $ruleFindings);
            }
        }
        
        return $findings;
    }

    /**
     * Get analysis summary for multiple files.
     */
    public function getAnalysisSummary(array $files): array
    {
        $totalFindings = 0;
        $errorCount = 0;
        $warningCount = 0;
        $infoCount = 0;
        
        foreach ($files as $file => $content) {
            $findings = $this->analyzeFile($file, $content);
            $totalFindings += count($findings);
            
            foreach ($findings as $finding) {
                switch ($finding['severity']) {
                    case 'error':
                        $errorCount++;
                        break;
                    case 'warning':
                        $warningCount++;
                        break;
                    case 'info':
                        $infoCount++;
                        break;
                }
            }
        }
        
        return [
            'total_files' => count($files),
            'total_findings' => $totalFindings,
            'error_count' => $errorCount,
            'warning_count' => $warningCount,
            'info_count' => $infoCount,
        ];
    }

    /**
     * Initialize all available rules.
     */
    private function initializeRules(): void
    {
        // Style & Formatting Rules
        $this->rules[] = new InconsistentIndentationRule();
        $this->rules[] = new VariableNamingRule();
        $this->rules[] = new MissingCommentsRule();
        $this->rules[] = new LineLengthRule();
        $this->rules[] = new TrailingWhitespaceRule();
        
        // Performance Rules
        $this->rules[] = new InefficientDataStepRule();
        $this->rules[] = new RedundantProcRule();
        
        // Security Rules
        $this->rules[] = new HardcodedCredentialsRule();
        $this->rules[] = new SqlInjectionRule();
        
        // Best Practices Rules
        $this->rules[] = new MissingErrorHandlingRule();
    }

    /**
     * Check if a rule is enabled in the configuration.
     */
    private function isRuleEnabled(string $ruleCode): bool
    {
        if (!$this->configuration) {
            return true; // Default to enabled if no configuration
        }
        
        return $this->configuration->isRuleEnabled($ruleCode);
    }

    /**
     * Get rule severity from configuration or default.
     */
    private function getRuleSeverity(string $ruleCode): string
    {
        if (!$this->configuration) {
            // Return default severity from rule definition
            $rule = Rule::where('code', $ruleCode)->first();
            return $rule ? $rule->default_severity : 'warning';
        }
        
        $severity = $this->configuration->getRuleSeverity($ruleCode);
        if ($severity) {
            return $severity;
        }
        
        // Fallback to default
        $rule = Rule::where('code', $ruleCode)->first();
        return $rule ? $rule->default_severity : 'warning';
    }
}
