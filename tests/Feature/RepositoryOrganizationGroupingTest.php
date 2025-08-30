<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\OAuthToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepositoryOrganizationGroupingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function repositories_are_grouped_by_organization_in_create_view()
    {
        // Create OAuth token for the user
        OAuthToken::factory()->create([
            'user_id' => $this->user->id,
            'provider' => 'github'
        ]);

        // Mock the GitProviderService to return repositories with organization info
        $this->mock(\App\Services\GitProviderService::class, function ($mock) {
            $mock->shouldReceive('getRepositories')
                ->andReturn([
                    [
                        'id' => '1',
                        'name' => 'repo1',
                        'full_name' => 'org1/repo1',
                        'url' => 'https://github.com/org1/repo1',
                        'default_branch' => 'main',
                        'private' => false,
                        'organization' => 'org1',
                        'provider' => 'github'
                    ],
                    [
                        'id' => '2',
                        'name' => 'repo2',
                        'full_name' => 'org1/repo2',
                        'url' => 'https://github.com/org1/repo2',
                        'default_branch' => 'main',
                        'private' => true,
                        'organization' => 'org1',
                        'provider' => 'github'
                    ],
                    [
                        'id' => '3',
                        'name' => 'repo3',
                        'full_name' => 'org2/repo3',
                        'url' => 'https://github.com/org2/repo3',
                        'default_branch' => 'main',
                        'private' => false,
                        'organization' => 'org2',
                        'provider' => 'github'
                    ]
                ]);
        });

        $response = $this->actingAs($this->user)
            ->get(route('repositories.create'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->component('Repositories/Create')
                 ->has('groupedRepositories')
                 ->where('groupedRepositories.org1.name', 'org1')
                 ->where('groupedRepositories.org2.name', 'org2')
                 ->has('groupedRepositories.org1.repositories', 2)
                 ->has('groupedRepositories.org2.repositories', 1)
        );
    }

    /** @test */
    public function repositories_without_organization_are_grouped_under_unknown()
    {
        // Create OAuth token for the user
        OAuthToken::factory()->create([
            'user_id' => $this->user->id,
            'provider' => 'github'
        ]);

        // Mock the GitProviderService to return repositories with and without organization info
        $this->mock(\App\Services\GitProviderService::class, function ($mock) {
            $mock->shouldReceive('getRepositories')
                ->andReturn([
                    [
                        'id' => '1',
                        'name' => 'repo1',
                        'full_name' => 'user/repo1',
                        'url' => 'https://github.com/user/repo1',
                        'default_branch' => 'main',
                        'private' => false,
                        'provider' => 'github'
                    ],
                    [
                        'id' => '2',
                        'name' => 'repo2',
                        'full_name' => 'org1/repo2',
                        'url' => 'https://github.com/org1/repo2',
                        'default_branch' => 'main',
                        'private' => true,
                        'organization' => 'org1',
                        'provider' => 'github'
                    ]
                ]);
        });

        $response = $this->actingAs($this->user)
            ->get(route('repositories.create'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => 
            $page->component('Repositories/Create')
                 ->has('groupedRepositories')
                 ->where('groupedRepositories.Unknown.name', 'Unknown')
                 ->where('groupedRepositories.org1.name', 'org1')
                 ->has('groupedRepositories.Unknown.repositories', 1)
                 ->has('groupedRepositories.org1.repositories', 1)
        );
    }
}