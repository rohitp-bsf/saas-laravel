<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Rule;
use App\Services\RuleEngineService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RuleAPIController extends Controller
{
    private RuleEngineService $ruleEngine;

    public function __construct(RuleEngineService $ruleEngine)
    {
        $this->ruleEngine = $ruleEngine;
    }

    /**
     * Display a listing of all available rules.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Rule::query();

        // Apply filters
        if ($request->has('category')) {
            $query->where('category', $request->get('category'));
        }

        if ($request->has('severity')) {
            $query->where('default_severity', $request->get('severity'));
        }

        if ($request->has('enabled')) {
            $query->where('is_enabled', $request->boolean('enabled'));
        }

        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'category');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Additional sorting by code within category
        if ($sortBy === 'category') {
            $query->orderBy('code', 'asc');
        }

        // Paginate or get all
        if ($request->has('per_page')) {
            $rules = $query->paginate($request->get('per_page', 50));
        } else {
            $rules = $query->get();
        }

        return response()->json($rules);
    }

    /**
     * Display the specified rule.
     */
    public function show(Rule $rule): JsonResponse
    {
        return response()->json($rule);
    }

    /**
     * Get all rule categories.
     */
    public function categories(): JsonResponse
    {
        $categories = Rule::select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->map(function ($category) {
                return [
                    'value' => $category,
                    'label' => ucfirst(str_replace('_', ' ', $category)),
                    'count' => Rule::where('category', $category)->count(),
                ];
            });

        return response()->json($categories);
    }

    /**
     * Search rules with advanced filtering.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2',
            'categories' => 'sometimes|array',
            'severities' => 'sometimes|array',
            'enabled_only' => 'sometimes|boolean',
        ]);

        $query = Rule::query();
        $searchTerm = $request->get('q');

        // Full-text search
        $query->where(function ($q) use ($searchTerm) {
            $q->where('name', 'like', "%{$searchTerm}%")
              ->orWhere('code', 'like', "%{$searchTerm}%")
              ->orWhere('description', 'like', "%{$searchTerm}%");
        });

        // Category filter
        if ($request->has('categories')) {
            $query->whereIn('category', $request->get('categories'));
        }

        // Severity filter
        if ($request->has('severities')) {
            $query->whereIn('default_severity', $request->get('severities'));
        }

        // Enabled filter
        if ($request->boolean('enabled_only')) {
            $query->where('is_enabled', true);
        }

        $rules = $query->orderBy('category')
                      ->orderBy('code')
                      ->limit(50)
                      ->get();

        // Add relevance scoring
        $rules = $rules->map(function ($rule) use ($searchTerm) {
            $score = 0;
            
            // Exact matches get higher scores
            if (stripos($rule->code, $searchTerm) !== false) {
                $score += 10;
            }
            if (stripos($rule->name, $searchTerm) !== false) {
                $score += 8;
            }
            if (stripos($rule->description, $searchTerm) !== false) {
                $score += 5;
            }
            
            $rule->relevance_score = $score;
            return $rule;
        })->sortByDesc('relevance_score')->values();

        return response()->json([
            'rules' => $rules,
            'total' => $rules->count(),
            'query' => $searchTerm,
        ]);
    }

    /**
     * Get rule suggestions based on findings.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $request->validate([
            'repository_id' => 'sometimes|exists:repositories,id',
            'file_path' => 'sometimes|string',
            'code_content' => 'sometimes|string',
        ]);

        // This would implement intelligent rule suggestions
        // based on code analysis, common issues, etc.
        
        $suggestions = [];
        
        // Example: suggest rules based on file type
        if ($request->has('file_path')) {
            $filePath = $request->get('file_path');
            $extension = pathinfo($filePath, PATHINFO_EXTENSION);
            
            if (strtolower($extension) === 'sas') {
                $suggestions = Rule::where('category', 'style')
                                  ->where('is_enabled', true)
                                  ->orderBy('code')
                                  ->limit(5)
                                  ->get();
            }
        }
        
        // Example: suggest rules based on recent findings
        if ($request->has('repository_id')) {
            $repositoryId = $request->get('repository_id');
            
            $commonViolations = \App\Models\Finding::whereHas('review', function ($q) use ($repositoryId) {
                $q->where('repository_id', $repositoryId);
            })
            ->select('rule_code', \DB::raw('count(*) as violation_count'))
            ->groupBy('rule_code')
            ->orderByDesc('violation_count')
            ->limit(5)
            ->pluck('rule_code');
            
            $suggestedRules = Rule::whereIn('code', $commonViolations)
                                 ->orderBy('category')
                                 ->get();
                                 
            $suggestions = $suggestions->merge($suggestedRules)->unique('id');
        }

        return response()->json([
            'suggestions' => $suggestions,
            'total' => $suggestions->count(),
        ]);
    }

    /**
     * Get rule usage statistics.
     */
    public function usage(Request $request): JsonResponse
    {
        $timeRange = $request->get('time_range', '30d');
        $startDate = $this->getStartDate($timeRange);

        $ruleUsage = \App\Models\Finding::where('created_at', '>=', $startDate)
            ->select('rule_code', \DB::raw('count(*) as usage_count'))
            ->groupBy('rule_code')
            ->orderByDesc('usage_count')
            ->limit(20)
            ->get()
            ->map(function ($usage) {
                $rule = Rule::where('code', $usage->rule_code)->first();
                return [
                    'rule_code' => $usage->rule_code,
                    'rule_name' => $rule ? $rule->name : 'Unknown Rule',
                    'category' => $rule ? $rule->category : 'unknown',
                    'usage_count' => $usage->usage_count,
                    'severity' => $rule ? $rule->default_severity : 'unknown',
                ];
            });

        return response()->json([
            'usage' => $ruleUsage,
            'time_range' => $timeRange,
            'total_rules' => Rule::count(),
            'active_rules' => Rule::where('is_enabled', true)->count(),
        ]);
    }

    /**
     * Get start date based on time range.
     */
    private function getStartDate(string $timeRange): \Carbon\Carbon
    {
        return match ($timeRange) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            '1y' => now()->subYear(),
            default => now()->subDays(30),
        };
    }
}