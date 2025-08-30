<?php

namespace Database\Factories;

use App\Models\Repository;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class RepositoryFactory extends Factory
{
    protected $model = Repository::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider' => $this->faker->randomElement(['github', 'gitlab', 'bitbucket']),
            'repository_url' => $this->faker->url(),
            'full_name' => $this->faker->userName() . '/' . $this->faker->slug(),
            'webhook_secret' => Str::random(40),
            'is_active' => $this->faker->boolean(80), // 80% chance of being active
        ];
    }

    public function github(): Factory
    {
        return $this->state(function (array $attributes) {
            $username = $this->faker->userName();
            $repoName = $this->faker->slug();
            
            return [
                'provider' => 'github',
                'repository_url' => "https://github.com/{$username}/{$repoName}",
                'full_name' => "{$username}/{$repoName}",
            ];
        });
    }

    public function gitlab(): Factory
    {
        return $this->state(function (array $attributes) {
            $username = $this->faker->userName();
            $repoName = $this->faker->slug();
            
            return [
                'provider' => 'gitlab',
                'repository_url' => "https://gitlab.com/{$username}/{$repoName}",
                'full_name' => "{$username}/{$repoName}",
            ];
        });
    }

    public function bitbucket(): Factory
    {
        return $this->state(function (array $attributes) {
            $username = $this->faker->userName();
            $repoName = $this->faker->slug();
            
            return [
                'provider' => 'bitbucket',
                'repository_url' => "https://bitbucket.org/{$username}/{$repoName}",
                'full_name' => "{$username}/{$repoName}",
            ];
        });
    }

    public function active(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'is_active' => true,
            ];
        });
    }

    public function inactive(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'is_active' => false,
            ];
        });
    }
}