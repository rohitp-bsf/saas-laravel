<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\OAuthToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OAuthDisconnectTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function user_can_disconnect_github_account()
    {
        // Create OAuth token for the user
        $oauthToken = OAuthToken::factory()->github()->create([
            'user_id' => $this->user->id,
        ]);

        $this->assertDatabaseHas('o_auth_tokens', [
            'id' => $oauthToken->id,
            'user_id' => $this->user->id,
            'provider' => 'github',
        ]);

        // Test disconnecting the GitHub account
        $response = $this->actingAs($this->user)
            ->delete(route('oauth.disconnect', 'github'));

        $response->assertRedirect(route('repositories.index'));
        $response->assertSessionHas('success', 'Github account disconnected successfully!');

        // Verify the OAuth token has been deleted
        $this->assertDatabaseMissing('o_auth_tokens', [
            'id' => $oauthToken->id,
        ]);
    }

    /** @test */
    public function user_cannot_disconnect_nonexistent_provider()
    {
        $response = $this->actingAs($this->user)
            ->delete(route('oauth.disconnect', 'nonexistent'));

        $response->assertNotFound();
    }

    /** @test */
    public function user_gets_error_when_disconnecting_not_connected_provider()
    {
        // User has no GitHub token
        $response = $this->actingAs($this->user)
            ->delete(route('oauth.disconnect', 'github'));

        $response->assertRedirect(route('repositories.index'));
        $response->assertSessionHas('error', 'No Github account found to disconnect.');
    }

    /** @test */
    public function unauthorized_user_cannot_disconnect_provider()
    {
        $response = $this->delete(route('oauth.disconnect', 'github'));

        $response->assertRedirect(route('login'));
    }
}