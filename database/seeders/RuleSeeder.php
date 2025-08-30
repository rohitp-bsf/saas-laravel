<?php

namespace Database\Seeders;

use App\Models\Rule;
use Illuminate\Database\Seeder;

class RuleSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $rules = [
            // Style & Formatting Rules
            [
                'code' => 'SF001',
                'name' => 'Inconsistent Indentation',
                'category' => 'style',
                'default_severity' => 'warning',
                'description' => 'Detects inconsistent indentation (mixed tabs/spaces)',
                'parameters' => ['indent_type' => 'spaces', 'indent_size' => 4],
                'is_active' => true,
            ],
            [
                'code' => 'SF002',
                'name' => 'Variable Naming Convention',
                'category' => 'style',
                'default_severity' => 'warning',
                'description' => 'Enforces consistent variable naming conventions',
                'parameters' => ['convention' => 'snake_case'],
                'is_active' => true,
            ],
            [
                'code' => 'SF003',
                'name' => 'Missing Comments',
                'category' => 'style',
                'default_severity' => 'info',
                'description' => 'Identifies complex logic without comments',
                'parameters' => ['complexity_threshold' => 5],
                'is_active' => true,
            ],
            [
                'code' => 'SF004',
                'name' => 'Line Length Limit',
                'category' => 'style',
                'default_severity' => 'warning',
                'description' => 'Warns when lines exceed maximum length',
                'parameters' => ['max_length' => 120],
                'is_active' => true,
            ],
            [
                'code' => 'SF005',
                'name' => 'Trailing Whitespace',
                'category' => 'style',
                'default_severity' => 'info',
                'description' => 'Detects trailing whitespace at line endings',
                'parameters' => [],
                'is_active' => true,
            ],

            // Performance Rules
            [
                'code' => 'PF001',
                'name' => 'Inefficient DATA Step',
                'category' => 'performance',
                'default_severity' => 'warning',
                'description' => 'Identifies inefficient DATA step operations',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'PF002',
                'name' => 'Redundant PROC Statements',
                'category' => 'performance',
                'default_severity' => 'warning',
                'description' => 'Detects redundant or duplicate PROC statements',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'PF003',
                'name' => 'Missing INDEX Usage',
                'category' => 'performance',
                'default_severity' => 'info',
                'description' => 'Suggests INDEX usage for large datasets',
                'parameters' => ['dataset_size_threshold' => 10000],
                'is_active' => true,
            ],
            [
                'code' => 'PF004',
                'name' => 'Inefficient WHERE Clause',
                'category' => 'performance',
                'default_severity' => 'warning',
                'description' => 'Identifies non-optimized WHERE clauses',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'PF005',
                'name' => 'Memory Inefficient Operations',
                'category' => 'performance',
                'default_severity' => 'error',
                'description' => 'Detects operations that may consume excessive memory',
                'parameters' => [],
                'is_active' => true,
            ],

            // Security Rules
            [
                'code' => 'SC001',
                'name' => 'Hardcoded Credentials',
                'category' => 'security',
                'default_severity' => 'error',
                'description' => 'Detects hardcoded passwords or credentials',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'SC002',
                'name' => 'SQL Injection Vulnerability',
                'category' => 'security',
                'default_severity' => 'error',
                'description' => 'Identifies potential SQL injection vulnerabilities',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'SC003',
                'name' => 'Sensitive Data Exposure',
                'category' => 'security',
                'default_severity' => 'warning',
                'description' => 'Warns about potential sensitive data exposure',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'SC004',
                'name' => 'Insecure File Permissions',
                'category' => 'security',
                'default_severity' => 'warning',
                'description' => 'Checks for insecure file permission settings',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'SC005',
                'name' => 'Unencrypted Data Transmission',
                'category' => 'security',
                'default_severity' => 'error',
                'description' => 'Detects unencrypted data transmission',
                'parameters' => [],
                'is_active' => true,
            ],

            // Best Practices Rules
            [
                'code' => 'BP001',
                'name' => 'Missing Macro Parameter Validation',
                'category' => 'best_practices',
                'default_severity' => 'warning',
                'description' => 'Checks for proper macro parameter validation',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'BP002',
                'name' => 'Improper Dataset Cleanup',
                'category' => 'best_practices',
                'default_severity' => 'warning',
                'description' => 'Ensures temporary datasets are properly cleaned up',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'BP003',
                'name' => 'Missing Error Handling',
                'category' => 'best_practices',
                'default_severity' => 'warning',
                'description' => 'Identifies code lacking proper error handling',
                'parameters' => [],
                'is_active' => true,
            ],
            [
                'code' => 'BP004',
                'name' => 'Overly Complex Nested Logic',
                'category' => 'best_practices',
                'default_severity' => 'warning',
                'description' => 'Detects overly complex nested logic structures',
                'parameters' => ['max_nesting_level' => 3],
                'is_active' => true,
            ],
            [
                'code' => 'BP005',
                'name' => 'Missing Documentation',
                'category' => 'best_practices',
                'default_severity' => 'info',
                'description' => 'Identifies undocumented macros and complex procedures',
                'parameters' => [],
                'is_active' => true,
            ],
        ];

        foreach ($rules as $rule) {
            Rule::create($rule);
        }
    }
}