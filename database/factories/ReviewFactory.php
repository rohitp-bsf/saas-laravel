<?php

namespace Database\Factories;

use App\Models\Review;
use App\Models\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        $startedAt = $this->faker->dateTimeBetween('-1 week', 'now');
        $completedAt = $this->faker->boolean(70) ? 
            $this->faker->dateTimeBetween($startedAt, 'now') : 
            null;

        $duration = $completedAt ? 
            $completedAt->getTimestamp() - $startedAt->getTimestamp() : 
            null;

        return [
            'repository_id' => Repository::factory(),
            'pull_request_number' => $this->faker->numberBetween(1, 999),
            'commit_sha' => $this->faker->sha1(),
            'base_branch' => 'main',
            'head_branch' => 'feature/' . $this->faker->slug(),
            'status' => $this->faker->randomElement(['pending', 'in_progress', 'completed', 'failed']),
            'overall_result' => $this->faker->randomElement(['passed', 'failed', 'warning']),
            'started_at' => $startedAt,
            'completed_at' => $completedAt,
            'stored_duration' => $duration,
            'summary' => [
                'files_analyzed' => $this->faker->numberBetween(1, 20),
                'total_findings' => $this->faker->numberBetween(0, 50),
                'error_count' => $this->faker->numberBetween(0, 5),
                'warning_count' => $this->faker->numberBetween(0, 15),
                'info_count' => $this->faker->numberBetween(0, 30),
            ],
        ];
    }

    public function pending(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending',
                'overall_result' => null,
                'started_at' => null,
                'completed_at' => null,
                'stored_duration' => null,
                'summary' => null,
            ];
        });
    }

    public function inProgress(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'in_progress',
                'overall_result' => null,
                'started_at' => now(),
                'completed_at' => null,
                'stored_duration' => null,
                'summary' => null,
            ];
        });
    }

    public function completed(): Factory
    {
        return $this->state(function (array $attributes) {
            $startedAt = $this->faker->dateTimeBetween('-1 week', '-1 hour');
            $completedAt = $this->faker->dateTimeBetween($startedAt, 'now');
            $duration = $completedAt->getTimestamp() - $startedAt->getTimestamp();

            return [
                'status' => 'completed',
                'started_at' => $startedAt,
                'completed_at' => $completedAt,
                'stored_duration' => $duration,
            ];
        });
    }

    public function failed(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'failed',
                'overall_result' => 'failed',
                'summary' => [
                    'files_analyzed' => $this->faker->numberBetween(1, 10),
                    'total_findings' => $this->faker->numberBetween(10, 50),
                    'error_count' => $this->faker->numberBetween(5, 20),
                    'warning_count' => $this->faker->numberBetween(5, 15),
                    'info_count' => $this->faker->numberBetween(0, 10),
                ],
            ];
        });
    }

    public function passed(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'completed',
                'overall_result' => 'passed',
                'summary' => [
                    'files_analyzed' => $this->faker->numberBetween(1, 20),
                    'total_findings' => $this->faker->numberBetween(0, 5),
                    'error_count' => 0,
                    'warning_count' => $this->faker->numberBetween(0, 3),
                    'info_count' => $this->faker->numberBetween(0, 2),
                ],
            ];
        });
    }

    public function withWarnings(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'completed',
                'overall_result' => 'warning',
                'summary' => [
                    'files_analyzed' => $this->faker->numberBetween(1, 15),
                    'total_findings' => $this->faker->numberBetween(5, 15),
                    'error_count' => 0,
                    'warning_count' => $this->faker->numberBetween(3, 10),
                    'info_count' => $this->faker->numberBetween(2, 5),
                ],
            ];
        });
    }
}