<?php

namespace Tests\Feature;

use App\Models\Repository;
use App\Models\User;
use App\Models\OAuthToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepositoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function user_can_view_repositories_index()
    {
        $response = $this->actingAs($this->user)
            ->get(route('repositories.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Repositories/Index'));
    }

    /** @test */
    public function user_can_view_create_repository_page()
    {
        $response = $this->actingAs($this->user)
            ->get(route('repositories.create'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Repositories/Create'));
    }

    /** @test */
    public function user_can_create_repository()
    {
        $repositoryData = [
            'provider' => 'github',
            'repository_url' => 'https://github.com/user/test-repo',
            'full_name' => 'user/test-repo',
            'default_branch' => 'main',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('repositories.store'), $repositoryData);

        $response->assertRedirect(route('repositories.index'));
        
        $this->assertDatabaseHas('repositories', [
            'user_id' => $this->user->id,
            'provider' => 'github',
            'repository_url' => 'https://github.com/user/test-repo',
            'full_name' => 'user/test-repo',
            'default_branch' => 'main',
            'is_active' => true,
        ]);
    }

    /** @test */
    public function user_cannot_create_duplicate_repository()
    {
        $existingRepo = Repository::factory()->create([
            'user_id' => $this->user->id,
            'repository_url' => 'https://github.com/user/test-repo'
        ]);

        $repositoryData = [
            'provider' => 'github',
            'repository_url' => 'https://github.com/user/test-repo',
            'full_name' => 'user/test-repo',
            'default_branch' => 'main',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('repositories.store'), $repositoryData);

        $response->assertSessionHasErrors('repository_url');
        
        $this->assertDatabaseCount('repositories', 1);
    }

    /** @test */
    public function user_can_view_repository_details()
    {
        $repository = Repository::factory()->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->get(route('repositories.show', $repository));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->component('Repositories/Show')
                 ->where('repository.id', $repository->id)
        );
    }

    /** @test */
    public function user_can_toggle_repository_status()
    {
        $repository = Repository::factory()->create([
            'user_id' => $this->user->id,
            'is_active' => true
        ]);

        $response = $this->actingAs($this->user)
            ->patch(route('repositories.toggle', $repository));

        $response->assertRedirect();
        $this->assertFalse($repository->fresh()->is_active);

        // Toggle back
        $response = $this->actingAs($this->user)
            ->patch(route('repositories.toggle', $repository));

        $response->assertRedirect();
        $this->assertTrue($repository->fresh()->is_active);
    }

    /** @test */
    public function user_can_delete_repository()
    {
        $repository = Repository::factory()->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->delete(route('repositories.destroy', $repository));

        $response->assertRedirect(route('repositories.index'));
        $this->assertDatabaseMissing('repositories', [
            'id' => $repository->id
        ]);
    }

    /** @test */
    public function user_cannot_view_other_users_repositories()
    {
        $otherUser = User::factory()->create();
        $otherRepository = Repository::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($this->user)
            ->get(route('repositories.show', $otherRepository));

        $response->assertForbidden();
    }

    /** @test */
    public function user_cannot_modify_other_users_repositories()
    {
        $otherUser = User::factory()->create();
        $otherRepository = Repository::factory()->create(['user_id' => $otherUser->id]);

        // Test toggle
        $response = $this->actingAs($this->user)
            ->patch(route('repositories.toggle', $otherRepository));
        $response->assertForbidden();

        // Test delete
        $response = $this->actingAs($this->user)
            ->delete(route('repositories.destroy', $otherRepository));
        $response->assertForbidden();
    }

    /** @test */
    public function repository_creation_validates_required_fields()
    {
        $response = $this->actingAs($this->user)
            ->post(route('repositories.store'), []);

        $response->assertSessionHasErrors(['provider', 'repository_url', 'full_name', 'default_branch']);
    }

    /** @test */
    public function repository_creation_validates_provider_values()
    {
        $response = $this->actingAs($this->user)
            ->post(route('repositories.store'), [
                'provider' => 'invalid_provider',
                'repository_url' => 'https://github.com/user/repo',
                'full_name' => 'user/repo',
                'default_branch' => 'main',
            ]);

        $response->assertSessionHasErrors('provider');
    }

    /** @test */
    public function repository_creation_validates_url_format()
    {
        $response = $this->actingAs($this->user)
            ->post(route('repositories.store'), [
                'provider' => 'github',
                'repository_url' => 'not-a-valid-url',
                'full_name' => 'user/repo',
                'default_branch' => 'main',
            ]);

        $response->assertSessionHasErrors('repository_url');
    }

    /** @test */
    public function repository_creation_creates_default_configuration()
    {
        $repositoryData = [
            'provider' => 'github',
            'repository_url' => 'https://github.com/user/test-repo',
            'full_name' => 'user/test-repo',
            'default_branch' => 'main',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('repositories.store'), $repositoryData);

        $repository = Repository::where('user_id', $this->user->id)->first();

        $this->assertNotNull($repository);
        $this->assertNotNull($repository->configuration);
        $this->assertIsArray($repository->configuration->rules_config);
        $this->assertIsArray($repository->configuration->thresholds);
    }

    /** @test */
    public function guest_cannot_access_repositories()
    {
        $repository = Repository::factory()->create(['user_id' => $this->user->id]);

        $this->get(route('repositories.index'))->assertRedirect(route('login'));
        $this->get(route('repositories.create'))->assertRedirect(route('login'));
        $this->get(route('repositories.show', $repository))->assertRedirect(route('login'));
        $this->post(route('repositories.store'), [])->assertRedirect(route('login'));
        $this->patch(route('repositories.toggle', $repository))->assertRedirect(route('login'));
        $this->delete(route('repositories.destroy', $repository))->assertRedirect(route('login'));
    }

    /** @test */
    public function repository_shows_connected_providers()
    {
        OAuthToken::factory()->create([
            'user_id' => $this->user->id,
            'provider' => 'github'
        ]);

        OAuthToken::factory()->create([
            'user_id' => $this->user->id,
            'provider' => 'gitlab'
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('repositories.index'));

        $response->assertInertia(fn ($page) => 
            $page->has('connectedProviders', 2)
                 ->where('connectedProviders.0', 'github')
                 ->where('connectedProviders.1', 'gitlab')
        );
    }
}