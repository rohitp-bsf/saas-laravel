<?php

namespace App\Services;

use App\Models\Configuration;
use App\Models\Rule;
use App\Models\Repository;
use App\Services\SAS\Rules\AbstractRule;
use Illuminate\Support\Collection;

class RuleEngineService
{
    private Repository $repository;
    private ?Configuration $configuration;
    private Collection $availableRules;

    public function __construct(Repository $repository)
    {
        $this->repository = $repository;
        $this->configuration = $repository->configuration;
        $this->availableRules = Rule::active()->get();
    }

    /**
     * Get all enabled rules for the repository.
     */
    public function getEnabledRules(): Collection
    {
        if (!$this->configuration) {
            return $this->availableRules;
        }

        return $this->availableRules->filter(function ($rule) {
            return $this->configuration->isRuleEnabled($rule->code);
        });
    }

    /**
     * Get rule configuration for a specific rule.
     */
    public function getRuleConfiguration(string $ruleCode): array
    {
        if (!$this->configuration) {
            $rule = $this->availableRules->firstWhere('code', $ruleCode);
            return [
                'enabled' => true,
                'severity' => $rule ? $rule->default_severity : 'warning',
                'parameters' => $rule ? $rule->parameters : [],
            ];
        }

        $config = $this->configuration->getRuleConfig($ruleCode);
        $rule = $this->availableRules->firstWhere('code', $ruleCode);

        return [
            'enabled' => $config['enabled'] ?? false,
            'severity' => $config['severity'] ?? ($rule ? $rule->default_severity : 'warning'),
            'parameters' => array_merge(
                $rule ? $rule->parameters : [],
                $config['parameters'] ?? []
            ),
        ];
    }

    /**
     * Update rule configuration.
     */
    public function updateRuleConfiguration(string $ruleCode, array $config): void
    {
        if (!$this->configuration) {
            $this->createDefaultConfiguration();
        }

        $rulesConfig = $this->configuration->rules_config;
        $rulesConfig[$ruleCode] = array_merge(
            $rulesConfig[$ruleCode] ?? [],
            $config
        );

        $this->configuration->update([
            'rules_config' => $rulesConfig,
        ]);
    }

    /**
     * Get severity thresholds.
     */
    public function getThresholds(): array
    {
        if (!$this->configuration) {
            return [
                'max_errors' => 0,
                'max_warnings' => 5,
                'block_on_failure' => true,
            ];
        }

        return $this->configuration->thresholds;
    }

    /**
     * Update severity thresholds.
     */
    public function updateThresholds(array $thresholds): void
    {
        if (!$this->configuration) {
            $this->createDefaultConfiguration();
        }

        $this->configuration->update([
            'thresholds' => array_merge(
                $this->configuration->thresholds,
                $thresholds
            ),
        ]);
    }

    /**
     * Check if findings exceed thresholds.
     */
    public function exceedsThresholds(array $summary): bool
    {
        $thresholds = $this->getThresholds();

        if ($summary['error_count'] > ($thresholds['max_errors'] ?? 0)) {
            return true;
        }

        if ($summary['warning_count'] > ($thresholds['max_warnings'] ?? 5)) {
            return true;
        }

        return false;
    }

    /**
     * Determine overall result based on findings and thresholds.
     */
    public function determineOverallResult(array $summary): string
    {
        $thresholds = $this->getThresholds();
        $blockOnFailure = $thresholds['block_on_failure'] ?? true;

        if ($summary['error_count'] > ($thresholds['max_errors'] ?? 0)) {
            return $blockOnFailure ? 'failed' : 'warning';
        }

        if ($summary['warning_count'] > ($thresholds['max_warnings'] ?? 5)) {
            return 'warning';
        }

        return 'passed';
    }

    /**
     * Get rules grouped by category.
     */
    public function getRulesByCategory(): Collection
    {
        return $this->availableRules->groupBy('category');
    }

    /**
     * Get rule statistics for the repository.
     */
    public function getRuleStatistics(): array
    {
        $enabled = $this->getEnabledRules();
        $total = $this->availableRules;

        $stats = [
            'total_rules' => $total->count(),
            'enabled_rules' => $enabled->count(),
            'disabled_rules' => $total->count() - $enabled->count(),
            'by_category' => [],
            'by_severity' => [],
        ];

        // Count by category
        foreach ($total->groupBy('category') as $category => $rules) {
            $enabledInCategory = $enabled->where('category', $category)->count();
            $stats['by_category'][$category] = [
                'total' => $rules->count(),
                'enabled' => $enabledInCategory,
                'disabled' => $rules->count() - $enabledInCategory,
            ];
        }

        // Count by severity
        foreach ($enabled->groupBy('default_severity') as $severity => $rules) {
            $stats['by_severity'][$severity] = $rules->count();
        }

        return $stats;
    }

    /**
     * Reset configuration to defaults.
     */
    public function resetToDefaults(): void
    {
        if (!$this->configuration) {
            $this->createDefaultConfiguration();
            return;
        }

        $rulesConfig = [];
        foreach ($this->availableRules as $rule) {
            $rulesConfig[$rule->code] = [
                'enabled' => true,
                'severity' => $rule->default_severity,
                'parameters' => $rule->parameters,
            ];
        }

        $this->configuration->update([
            'rules_config' => $rulesConfig,
            'thresholds' => [
                'max_errors' => 0,
                'max_warnings' => 5,
                'block_on_failure' => true,
            ],
        ]);
    }

    /**
     * Export configuration as JSON.
     */
    public function exportConfiguration(): array
    {
        if (!$this->configuration) {
            return [];
        }

        return [
            'rules_config' => $this->configuration->rules_config,
            'thresholds' => $this->configuration->thresholds,
            'exported_at' => now()->toISOString(),
            'repository' => $this->repository->full_name,
        ];
    }

    /**
     * Import configuration from array.
     */
    public function importConfiguration(array $config): void
    {
        if (!$this->configuration) {
            $this->createDefaultConfiguration();
        }

        $update = [];
        
        if (isset($config['rules_config'])) {
            $update['rules_config'] = $config['rules_config'];
        }
        
        if (isset($config['thresholds'])) {
            $update['thresholds'] = $config['thresholds'];
        }

        if (!empty($update)) {
            $this->configuration->update($update);
        }
    }

    /**
     * Validate configuration.
     */
    public function validateConfiguration(array $config): array
    {
        $errors = [];
        
        // Validate rules_config
        if (isset($config['rules_config'])) {
            foreach ($config['rules_config'] as $ruleCode => $ruleConfig) {
                if (!$this->availableRules->firstWhere('code', $ruleCode)) {
                    $errors[] = "Unknown rule code: {$ruleCode}";
                    continue;
                }
                
                if (isset($ruleConfig['severity'])) {
                    $validSeverities = ['error', 'warning', 'info'];
                    if (!in_array($ruleConfig['severity'], $validSeverities)) {
                        $errors[] = "Invalid severity for rule {$ruleCode}: {$ruleConfig['severity']}";
                    }
                }
                
                if (isset($ruleConfig['enabled']) && !is_bool($ruleConfig['enabled'])) {
                    $errors[] = "Rule {$ruleCode} 'enabled' must be boolean";
                }
            }
        }
        
        // Validate thresholds
        if (isset($config['thresholds'])) {
            $thresholds = $config['thresholds'];
            
            if (isset($thresholds['max_errors']) && (!is_int($thresholds['max_errors']) || $thresholds['max_errors'] < 0)) {
                $errors[] = "max_errors must be a non-negative integer";
            }
            
            if (isset($thresholds['max_warnings']) && (!is_int($thresholds['max_warnings']) || $thresholds['max_warnings'] < 0)) {
                $errors[] = "max_warnings must be a non-negative integer";
            }
            
            if (isset($thresholds['block_on_failure']) && !is_bool($thresholds['block_on_failure'])) {
                $errors[] = "block_on_failure must be boolean";
            }
        }
        
        return $errors;
    }

    /**
     * Create default configuration.
     */
    private function createDefaultConfiguration(): void
    {
        $rulesConfig = [];
        foreach ($this->availableRules as $rule) {
            $rulesConfig[$rule->code] = [
                'enabled' => true,
                'severity' => $rule->default_severity,
            ];
        }

        $this->configuration = Configuration::create([
            'repository_id' => $this->repository->id,
            'rules_config' => $rulesConfig,
            'thresholds' => [
                'max_errors' => 0,
                'max_warnings' => 5,
                'block_on_failure' => true,
            ],
            'is_active' => true,
        ]);

        $this->repository->load('configuration');
    }
}
