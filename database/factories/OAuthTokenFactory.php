<?php

namespace Database\Factories;

use App\Models\OAuthToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OAuthTokenFactory extends Factory
{
    protected $model = OAuthToken::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider' => $this->faker->randomElement(['github', 'gitlab', 'bitbucket']),
            'access_token' => Str::random(40),
            'refresh_token' => $this->faker->boolean(70) ? Str::random(40) : null,
            'expires_at' => $this->faker->boolean(80) ? 
                $this->faker->dateTimeBetween('now', '+1 year') : 
                null,
        ];
    }

    public function github(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'provider' => 'github',
                'access_token' => 'gho_' . Str::random(36),
            ];
        });
    }

    public function gitlab(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'provider' => 'gitlab',
                'access_token' => 'glpat-' . Str::random(20),
            ];
        });
    }

    public function bitbucket(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'provider' => 'bitbucket',
                'access_token' => Str::random(32),
            ];
        });
    }

    public function expired(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'expires_at' => $this->faker->dateTimeBetween('-1 year', '-1 day'),
            ];
        });
    }

    public function withRefreshToken(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'refresh_token' => Str::random(40),
            ];
        });
    }
}