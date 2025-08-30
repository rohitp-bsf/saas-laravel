<?php

namespace Database\Factories;

use App\Models\Configuration;
use App\Models\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConfigurationFactory extends Factory
{
    protected $model = Configuration::class;

    public function definition(): array
    {
        return [
            'repository_id' => Repository::factory(),
            'rule_settings' => [
                'enabled_rules' => [
                    'SAS001',
                    'SAS002', 
                    'STYLE01',
                    'PERF01'
                ],
                'disabled_rules' => [
                    'SAS999'
                ],
                'rule_overrides' => [
                    'SAS001' => ['severity' => 'error'],
                    'STYLE01' => ['severity' => 'warning'],
                ]
            ],
            'global_settings' => [
                'max_errors' => $this->faker->numberBetween(0, 10),
                'max_warnings' => $this->faker->numberBetween(5, 20),
                'max_info' => $this->faker->numberBetween(10, 50),
                'block_on_failure' => $this->faker->boolean(),
                'auto_fix_enabled' => $this->faker->boolean(30),
                'exclude_patterns' => [
                    '*.test.sas',
                    'temp/*'
                ],
                'include_patterns' => [
                    '*.sas'
                ]
            ],
        ];
    }

    public function strict(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'global_settings' => [
                    'max_errors' => 0,
                    'max_warnings' => 5,
                    'max_info' => 10,
                    'block_on_failure' => true,
                    'auto_fix_enabled' => false,
                    'exclude_patterns' => [],
                    'include_patterns' => ['*.sas']
                ],
            ];
        });
    }

    public function lenient(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'global_settings' => [
                    'max_errors' => 20,
                    'max_warnings' => 50,
                    'max_info' => 100,
                    'block_on_failure' => false,
                    'auto_fix_enabled' => true,
                    'exclude_patterns' => ['*.test.sas', 'temp/*', 'legacy/*'],
                    'include_patterns' => ['*.sas']
                ],
            ];
        });
    }

    public function withCustomRules(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'rule_settings' => [
                    'enabled_rules' => [
                        'SAS001', 'SAS002', 'SAS003',
                        'STYLE01', 'STYLE02', 'STYLE03',
                        'PERF01', 'PERF02',
                        'SEC01', 'SEC02'
                    ],
                    'disabled_rules' => [
                        'SAS999', 'LEGACY01'
                    ],
                    'rule_overrides' => [
                        'SAS001' => ['severity' => 'error'],
                        'SAS002' => ['severity' => 'warning'],
                        'STYLE01' => ['severity' => 'info'],
                        'PERF01' => ['severity' => 'warning'],
                        'SEC01' => ['severity' => 'error'],
                    ]
                ],
            ];
        });
    }
}