<?php

namespace Tests\Unit\Models;

use App\Models\User;
use App\Models\Repository;
use App\Models\Configuration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_belongs_to_a_user()
    {
        $repository = Repository::factory()->create(['user_id' => $this->user->id]);

        $this->assertInstanceOf(User::class, $repository->user);
        $this->assertEquals($this->user->id, $repository->user->id);
    }

    /** @test */
    public function it_can_have_a_configuration()
    {
        $repository = Repository::factory()->create(['user_id' => $this->user->id]);
        $configuration = Configuration::factory()->create(['repository_id' => $repository->id]);

        $this->assertInstanceOf(Configuration::class, $repository->configuration);
        $this->assertEquals($configuration->id, $repository->configuration->id);
    }

    /** @test */
    public function it_can_have_reviews()
    {
        $repository = Repository::factory()->create(['user_id' => $this->user->id]);
        $review = \App\Models\Review::factory()->create(['repository_id' => $repository->id]);

        $this->assertCount(1, $repository->reviews);
        $this->assertEquals($review->id, $repository->reviews->first()->id);
    }

    /** @test */
    public function it_generates_webhook_secret_on_creation()
    {
        $repository = Repository::factory()->create(['user_id' => $this->user->id]);

        $this->assertNotNull($repository->webhook_secret);
        $this->assertEquals(40, strlen($repository->webhook_secret));
    }

    /** @test */
    public function it_has_correct_fillable_attributes()
    {
        $repository = new Repository();
        $expected = [
            'provider',
            'repository_url',
            'full_name',
            'webhook_secret',
            'is_active',
        ];

        $this->assertEquals($expected, $repository->getFillable());
    }

    /** @test */
    public function it_casts_is_active_to_boolean()
    {
        $repository = Repository::factory()->create([
            'user_id' => $this->user->id,
            'is_active' => '1'
        ]);

        $this->assertTrue($repository->is_active);
        $this->assertIsBool($repository->is_active);
    }

    /** @test */
    public function it_can_be_toggled_active_inactive()
    {
        $repository = Repository::factory()->create([
            'user_id' => $this->user->id,
            'is_active' => true
        ]);

        $repository->update(['is_active' => false]);
        $this->assertFalse($repository->fresh()->is_active);

        $repository->update(['is_active' => true]);
        $this->assertTrue($repository->fresh()->is_active);
    }

    /** @test */
    public function it_validates_provider_is_supported()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Repository::factory()->create([
            'user_id' => $this->user->id,
            'provider' => 'unsupported_provider'
        ]);
    }

    /** @test */
    public function it_requires_unique_repository_url_per_user()
    {
        $url = 'https://github.com/user/repo';
        
        Repository::factory()->create([
            'user_id' => $this->user->id,
            'repository_url' => $url
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Repository::factory()->create([
            'user_id' => $this->user->id,
            'repository_url' => $url
        ]);
    }

    /** @test */
    public function different_users_can_have_same_repository_url()
    {
        $user2 = User::factory()->create();
        $url = 'https://github.com/user/repo';
        
        $repo1 = Repository::factory()->create([
            'user_id' => $this->user->id,
            'repository_url' => $url
        ]);

        $repo2 = Repository::factory()->create([
            'user_id' => $user2->id,
            'repository_url' => $url
        ]);

        $this->assertNotEquals($repo1->id, $repo2->id);
        $this->assertEquals($url, $repo1->repository_url);
        $this->assertEquals($url, $repo2->repository_url);
    }
}