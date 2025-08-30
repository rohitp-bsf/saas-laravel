<?php

namespace App\Http\Controllers;

use App\Models\Repository;
use App\Models\Rule;
use App\Services\RuleEngineService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class ConfigurationController extends Controller
{
    /**
     * Display repository configuration.
     */
    public function show(Repository $repository): Response
    {
        $this->authorize('view', $repository);
        
        $ruleEngine = new RuleEngineService($repository);
        
        return Inertia::render('Repositories/Configuration', [
            'repository' => $repository->load('configuration'),
            'rules' => $ruleEngine->getRulesByCategory(),
            'statistics' => $ruleEngine->getRuleStatistics(),
            'thresholds' => $ruleEngine->getThresholds(),
        ]);
    }

    /**
     * Update repository configuration.
     */
    public function update(Request $request, Repository $repository): RedirectResponse
    {
        $this->authorize('update', $repository);
        
        $request->validate([
            'rules_config' => 'array',
            'thresholds' => 'array',
            'thresholds.max_errors' => 'integer|min:0',
            'thresholds.max_warnings' => 'integer|min:0',
            'thresholds.block_on_failure' => 'boolean',
        ]);
        
        $ruleEngine = new RuleEngineService($repository);
        
        // Validate configuration
        $configData = $request->only(['rules_config', 'thresholds']);
        $errors = $ruleEngine->validateConfiguration($configData);
        
        if (!empty($errors)) {
            return redirect()->back()
                ->withErrors(['configuration' => implode(', ', $errors)])
                ->withInput();
        }
        
        // Update configuration
        if ($request->has('rules_config')) {
            foreach ($request->rules_config as $ruleCode => $config) {
                $ruleEngine->updateRuleConfiguration($ruleCode, $config);
            }
        }
        
        if ($request->has('thresholds')) {
            $ruleEngine->updateThresholds($request->thresholds);
        }
        
        return redirect()->back()
            ->with('success', 'Configuration updated successfully!');
    }

    /**
     * Reset configuration to defaults.
     */
    public function reset(Repository $repository): RedirectResponse
    {
        $this->authorize('update', $repository);
        
        $ruleEngine = new RuleEngineService($repository);
        $ruleEngine->resetToDefaults();
        
        return redirect()->back()
            ->with('success', 'Configuration reset to defaults!');
    }

    /**
     * Export configuration as JSON.
     */
    public function export(Repository $repository): JsonResponse
    {
        $this->authorize('view', $repository);
        
        $ruleEngine = new RuleEngineService($repository);
        $config = $ruleEngine->exportConfiguration();
        
        return response()->json($config)
            ->header('Content-Disposition', 'attachment; filename="' . 
                str_replace('/', '_', $repository->full_name) . '_config.json"');
    }

    /**
     * Import configuration from JSON.
     */
    public function import(Request $request, Repository $repository): RedirectResponse
    {
        $this->authorize('update', $repository);
        
        $request->validate([
            'config_file' => 'required|file|mimes:json',
        ]);
        
        try {
            $configContent = file_get_contents($request->file('config_file')->getRealPath());
            $configData = json_decode($configContent, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON format');
            }
            
            $ruleEngine = new RuleEngineService($repository);
            
            // Validate configuration
            $errors = $ruleEngine->validateConfiguration($configData);
            if (!empty($errors)) {
                return redirect()->back()
                    ->withErrors(['import' => 'Configuration validation failed: ' . implode(', ', $errors)]);
            }
            
            // Import configuration
            $ruleEngine->importConfiguration($configData);
            
            return redirect()->back()
                ->with('success', 'Configuration imported successfully!');
                
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['import' => 'Failed to import configuration: ' . $e->getMessage()]);
        }
    }

    /**
     * Get rule details via API.
     */
    public function getRuleDetails(string $ruleCode): JsonResponse
    {
        $rule = Rule::where('code', $ruleCode)->first();
        
        if (!$rule) {
            return response()->json(['error' => 'Rule not found'], 404);
        }
        
        return response()->json([
            'code' => $rule->code,
            'name' => $rule->name,
            'description' => $rule->description,
            'category' => $rule->category,
            'default_severity' => $rule->default_severity,
            'parameters' => $rule->parameters,
        ]);
    }

    /**
     * Update individual rule configuration via API.
     */
    public function updateRule(Request $request, Repository $repository, string $ruleCode): JsonResponse
    {
        $this->authorize('update', $repository);
        
        $validator = Validator::make($request->all(), [
            'enabled' => 'boolean',
            'severity' => 'in:error,warning,info',
            'parameters' => 'array',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $rule = Rule::where('code', $ruleCode)->first();
        if (!$rule) {
            return response()->json(['error' => 'Rule not found'], 404);
        }
        
        $ruleEngine = new RuleEngineService($repository);
        $ruleEngine->updateRuleConfiguration($ruleCode, $request->only(['enabled', 'severity', 'parameters']));
        
        return response()->json([
            'message' => 'Rule configuration updated successfully',
            'configuration' => $ruleEngine->getRuleConfiguration($ruleCode),
        ]);
    }

    /**
     * Get configuration statistics.
     */
    public function statistics(Repository $repository): JsonResponse
    {
        $this->authorize('view', $repository);
        
        $ruleEngine = new RuleEngineService($repository);
        
        return response()->json([
            'statistics' => $ruleEngine->getRuleStatistics(),
            'thresholds' => $ruleEngine->getThresholds(),
        ]);
    }

    /**
     * Preview configuration changes.
     */
    public function preview(Request $request, Repository $repository): JsonResponse
    {
        $this->authorize('view', $repository);
        
        $configData = $request->only(['rules_config', 'thresholds']);
        $ruleEngine = new RuleEngineService($repository);
        
        // Validate configuration
        $errors = $ruleEngine->validateConfiguration($configData);
        
        if (!empty($errors)) {
            return response()->json(['errors' => $errors], 422);
        }
        
        // Calculate what would change
        $currentConfig = $ruleEngine->exportConfiguration();
        $changes = $this->calculateConfigChanges($currentConfig, $configData);
        
        return response()->json([
            'valid' => true,
            'changes' => $changes,
            'summary' => [
                'rules_changed' => count($changes['rules']),
                'thresholds_changed' => !empty($changes['thresholds']),
            ],
        ]);
    }

    /**
     * Calculate configuration changes.
     */
    private function calculateConfigChanges(array $current, array $new): array
    {
        $changes = [
            'rules' => [],
            'thresholds' => [],
        ];
        
        // Compare rules
        if (isset($new['rules_config'])) {
            foreach ($new['rules_config'] as $ruleCode => $newConfig) {
                $currentRuleConfig = $current['rules_config'][$ruleCode] ?? [];
                
                $ruleDiff = array_diff_assoc($newConfig, $currentRuleConfig);
                if (!empty($ruleDiff)) {
                    $changes['rules'][$ruleCode] = [
                        'old' => $currentRuleConfig,
                        'new' => $newConfig,
                        'changes' => $ruleDiff,
                    ];
                }
            }
        }
        
        // Compare thresholds
        if (isset($new['thresholds'])) {
            $thresholdDiff = array_diff_assoc($new['thresholds'], $current['thresholds'] ?? []);
            if (!empty($thresholdDiff)) {
                $changes['thresholds'] = [
                    'old' => $current['thresholds'] ?? [],
                    'new' => $new['thresholds'],
                    'changes' => $thresholdDiff,
                ];
            }
        }
        
        return $changes;
    }
}
