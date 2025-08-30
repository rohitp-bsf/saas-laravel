<?php

namespace Tests\Feature\API;

use App\Models\User;
use App\Models\Repository;
use App\Models\Review;
use App\Models\Finding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RepositoryAPITest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_requires_authentication_for_api_access()
    {
        $response = $this->getJson('/api/v1/repositories');
        $response->assertStatus(401);
    }

    /** @test */
    public function it_can_list_user_repositories()
    {
        Sanctum::actingAs($this->user);

        $repositories = Repository::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->getJson('/api/v1/repositories');

        $response->assertStatus(200)
                 ->assertJsonCount(3)
                 ->assertJsonStructure([
                     '*' => [
                         'id',
                         'provider',
                         'repository_url',
                         'full_name',
                         'is_active',
                         'created_at',
                         'updated_at'
                     ]
                 ]);
    }

    /** @test */
    public function it_can_filter_repositories_by_provider()
    {
        Sanctum::actingAs($this->user);

        Repository::factory()->create(['user_id' => $this->user->id, 'provider' => 'github']);
        Repository::factory()->create(['user_id' => $this->user->id, 'provider' => 'gitlab']);
        Repository::factory()->create(['user_id' => $this->user->id, 'provider' => 'github']);

        $response = $this->getJson('/api/v1/repositories?provider=github');

        $response->assertStatus(200)
                 ->assertJsonCount(2);
    }

    /** @test */
    public function it_can_filter_repositories_by_active_status()
    {
        Sanctum::actingAs($this->user);

        Repository::factory()->create(['user_id' => $this->user->id, 'is_active' => true]);
        Repository::factory()->create(['user_id' => $this->user->id, 'is_active' => false]);
        Repository::factory()->create(['user_id' => $this->user->id, 'is_active' => true]);

        $response = $this->getJson('/api/v1/repositories?active=1');

        $response->assertStatus(200)
                 ->assertJsonCount(2);
    }

    /** @test */
    public function it_can_search_repositories()
    {
        Sanctum::actingAs($this->user);

        Repository::factory()->create(['user_id' => $this->user->id, 'full_name' => 'user/test-repo']);
        Repository::factory()->create(['user_id' => $this->user->id, 'full_name' => 'user/other-repo']);
        Repository::factory()->create(['user_id' => $this->user->id, 'full_name' => 'user/test-project']);

        $response = $this->getJson('/api/v1/repositories?search=test');

        $response->assertStatus(200)
                 ->assertJsonCount(2);
    }

    /** @test */
    public function it_can_create_repository_via_api()
    {
        Sanctum::actingAs($this->user);

        $repositoryData = [
            'provider' => 'github',
            'repository_url' => 'https://github.com/user/test-repo',
            'full_name' => 'user/test-repo',
        ];

        $response = $this->postJson('/api/v1/repositories', $repositoryData);

        $response->assertStatus(201)
                 ->assertJsonFragment([
                     'provider' => 'github',
                     'repository_url' => 'https://github.com/user/test-repo',
                     'full_name' => 'user/test-repo',
                     'is_active' => true,
                 ]);

        $this->assertDatabaseHas('repositories', [
            'user_id' => $this->user->id,
            'provider' => 'github',
            'repository_url' => 'https://github.com/user/test-repo',
        ]);
    }

    /** @test */
    public function it_prevents_duplicate_repository_creation()
    {
        Sanctum::actingAs($this->user);

        $existingRepo = Repository::factory()->create([
            'user_id' => $this->user->id,
            'repository_url' => 'https://github.com/user/test-repo'
        ]);

        $repositoryData = [
            'provider' => 'github',
            'repository_url' => 'https://github.com/user/test-repo',
            'full_name' => 'user/test-repo',
        ];

        $response = $this->postJson('/api/v1/repositories', $repositoryData);

        $response->assertStatus(409)
                 ->assertJsonFragment(['error' => 'Repository already connected']);
    }

    /** @test */
    public function it_can_show_repository_details()
    {
        Sanctum::actingAs($this->user);

        $repository = Repository::factory()->create(['user_id' => $this->user->id]);
        $review = Review::factory()->create(['repository_id' => $repository->id]);

        $response = $this->getJson("/api/v1/repositories/{$repository->id}");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'id',
                     'provider',
                     'repository_url',
                     'full_name',
                     'is_active',
                     'configuration',
                     'reviews' => [
                         '*' => [
                             'id',
                             'pull_request_number',
                             'status',
                             'overall_result'
                         ]
                     ]
                 ]);
    }

    /** @test */
    public function it_can_toggle_repository_status()
    {
        Sanctum::actingAs($this->user);

        $repository = Repository::factory()->create([
            'user_id' => $this->user->id,
            'is_active' => true
        ]);

        $response = $this->patchJson("/api/v1/repositories/{$repository->id}/toggle");

        $response->assertStatus(200)
                 ->assertJsonFragment([
                     'message' => 'Repository status updated',
                     'is_active' => false
                 ]);

        $this->assertFalse($repository->fresh()->is_active);
    }

    /** @test */
    public function it_can_delete_repository()
    {
        Sanctum::actingAs($this->user);

        $repository = Repository::factory()->create(['user_id' => $this->user->id]);

        $response = $this->deleteJson("/api/v1/repositories/{$repository->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment(['message' => 'Repository deleted successfully']);

        $this->assertDatabaseMissing('repositories', ['id' => $repository->id]);
    }

    /** @test */
    public function it_can_get_repository_configuration()
    {
        Sanctum::actingAs($this->user);

        $repository = Repository::factory()->create(['user_id' => $this->user->id]);

        $response = $this->getJson("/api/v1/repositories/{$repository->id}/configuration");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'id',
                     'repository_id',
                     'rule_settings',
                     'global_settings'
                 ]);
    }

    /** @test */
    public function it_can_update_repository_configuration()
    {
        Sanctum::actingAs($this->user);

        $repository = Repository::factory()->create(['user_id' => $this->user->id]);

        $configData = [
            'rule_settings' => [
                'SAS001' => ['enabled' => true, 'severity' => 'error'],
                'SAS002' => ['enabled' => false],
            ],
            'global_settings' => [
                'max_errors' => 5,
                'max_warnings' => 10,
            ]
        ];

        $response = $this->putJson("/api/v1/repositories/{$repository->id}/configuration", $configData);

        $response->assertStatus(200)
                 ->assertJsonFragment($configData);

        $this->assertDatabaseHas('configurations', [
            'repository_id' => $repository->id,
        ]);
    }

    /** @test */
    public function it_can_reset_repository_configuration()
    {
        Sanctum::actingAs($this->user);

        $repository = Repository::factory()->create(['user_id' => $this->user->id]);

        $response = $this->postJson("/api/v1/repositories/{$repository->id}/configuration/reset");

        $response->assertStatus(200)
                 ->assertJsonFragment(['message' => 'Configuration reset to defaults']);
    }

    /** @test */
    public function it_prevents_unauthorized_access_to_other_users_repositories()
    {
        $otherUser = User::factory()->create();
        $otherRepository = Repository::factory()->create(['user_id' => $otherUser->id]);

        Sanctum::actingAs($this->user);

        // Test show
        $response = $this->getJson("/api/v1/repositories/{$otherRepository->id}");
        $response->assertStatus(403);

        // Test update
        $response = $this->putJson("/api/v1/repositories/{$otherRepository->id}", ['is_active' => false]);
        $response->assertStatus(403);

        // Test delete
        $response = $this->deleteJson("/api/v1/repositories/{$otherRepository->id}");
        $response->assertStatus(403);
    }

    /** @test */
    public function it_validates_repository_creation_data()
    {
        Sanctum::actingAs($this->user);

        // Missing required fields
        $response = $this->postJson('/api/v1/repositories', []);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['provider', 'repository_url', 'full_name']);

        // Invalid provider
        $response = $this->postJson('/api/v1/repositories', [
            'provider' => 'invalid',
            'repository_url' => 'https://github.com/user/repo',
            'full_name' => 'user/repo',
        ]);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['provider']);

        // Invalid URL
        $response = $this->postJson('/api/v1/repositories', [
            'provider' => 'github',
            'repository_url' => 'not-a-url',
            'full_name' => 'user/repo',
        ]);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['repository_url']);
    }

    /** @test */
    public function it_can_paginate_repositories()
    {
        Sanctum::actingAs($this->user);

        Repository::factory()->count(25)->create(['user_id' => $this->user->id]);

        $response = $this->getJson('/api/v1/repositories?per_page=10');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data',
                     'current_page',
                     'last_page',
                     'per_page',
                     'total'
                 ])
                 ->assertJsonFragment(['per_page' => 10]);
    }
}