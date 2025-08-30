<?php

namespace Database\Factories;

use App\Models\Finding;
use App\Models\Review;
use App\Models\Rule;
use Illuminate\Database\Eloquent\Factories\Factory;

class FindingFactory extends Factory
{
    protected $model = Finding::class;

    public function definition(): array
    {
        return [
            'review_id' => Review::factory(),
            'rule_code' => 'SAS' . str_pad($this->faker->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
            'message' => $this->faker->sentence(),
            'file_path' => $this->faker->filePath() . '.sas',
            'line_number' => $this->faker->numberBetween(1, 500),
            'column_number' => $this->faker->numberBetween(1, 100),
            'severity' => $this->faker->randomElement(['error', 'warning', 'info']),
            'suggestion' => $this->faker->sentence(),
        ];
    }

    public function error(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'severity' => 'error',
                'rule_code' => 'SAS' . str_pad($this->faker->numberBetween(1, 50), 3, '0', STR_PAD_LEFT),
                'message' => $this->faker->randomElement([
                    'Syntax error: missing semicolon',
                    'Undefined variable reference',
                    'Invalid data step syntax',
                    'Procedure name not recognized',
                ]),
            ];
        });
    }

    public function warning(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'severity' => 'warning',
                'rule_code' => 'SAS' . str_pad($this->faker->numberBetween(51, 150), 3, '0', STR_PAD_LEFT),
                'message' => $this->faker->randomElement([
                    'Inconsistent indentation style',
                    'Variable name does not follow naming convention',
                    'Missing documentation comment',
                    'Inefficient sorting method used',
                ]),
            ];
        });
    }

    public function info(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'severity' => 'info',
                'rule_code' => 'SAS' . str_pad($this->faker->numberBetween(151, 999), 3, '0', STR_PAD_LEFT),
                'message' => $this->faker->randomElement([
                    'Consider using more descriptive variable names',
                    'Code could be optimized for better performance',
                    'Additional comment would improve readability',
                    'Consider using macro for repeated code',
                ]),
            ];
        });
    }

    public function styleViolation(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'severity' => 'warning',
                'rule_code' => 'STYLE' . str_pad($this->faker->numberBetween(1, 99), 2, '0', STR_PAD_LEFT),
                'message' => $this->faker->randomElement([
                    'Line exceeds maximum length of 80 characters',
                    'Inconsistent use of spaces around operators',
                    'Missing blank line after procedure declaration',
                    'Trailing whitespace detected',
                ]),
            ];
        });
    }

    public function performanceIssue(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'severity' => $this->faker->randomElement(['warning', 'info']),
                'rule_code' => 'PERF' . str_pad($this->faker->numberBetween(1, 99), 2, '0', STR_PAD_LEFT),
                'message' => $this->faker->randomElement([
                    'Inefficient data step operation detected',
                    'Consider using hash join instead of merge',
                    'Unnecessary sorting operation',
                    'Large dataset processing could be optimized',
                ]),
            ];
        });
    }

    public function securityIssue(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'severity' => 'error',
                'rule_code' => 'SEC' . str_pad($this->faker->numberBetween(1, 99), 2, '0', STR_PAD_LEFT),
                'message' => $this->faker->randomElement([
                    'Hardcoded password or sensitive data detected',
                    'Potential SQL injection vulnerability',
                    'Insecure file path operation',
                    'Missing input validation',
                ]),
            ];
        });
    }

    public function inFile(string $filePath): Factory
    {
        return $this->state(function (array $attributes) use ($filePath) {
            return [
                'file_path' => $filePath,
            ];
        });
    }

    public function atLine(int $lineNumber): Factory
    {
        return $this->state(function (array $attributes) use ($lineNumber) {
            return [
                'line_number' => $lineNumber,
            ];
        });
    }
}