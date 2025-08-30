<?php

namespace App\Http\Controllers;

use App\Models\OAuthToken;
use App\Services\GitProviderService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Inertia\Inertia;
use Inertia\Response;

class OAuthController extends Controller
{
    /**
     * Redirect the user to the OAuth provider authentication page.
     */
    public function redirect(string $provider): RedirectResponse
    {
        $this->validateProvider($provider);
        
        return Socialite::driver($provider)
            ->scopes($this->getProviderScopes($provider))
            ->redirect();
    }

    /**
     * Handle the OAuth provider callback.
     */
    public function callback(string $provider): RedirectResponse
    {
        $this->validateProvider($provider);
        
        try {
            $oauthUser = Socialite::driver($provider)->user();
            
            // Store or update OAuth token
            $oauthToken = OAuthToken::updateOrCreate(
                [
                    'user_id' => Auth::id(),
                    'provider' => $provider,
                ],
                [
                    'access_token' => $oauthUser->token,
                    'refresh_token' => $oauthUser->refreshToken,
                    'expires_at' => $oauthUser->expiresIn ? now()->addSeconds($oauthUser->expiresIn) : null,
                ]
            );

            // Auto-fetch repositories after successful OAuth connection
            return redirect()->route('repositories.auto-connect')
                ->with('success', ucfirst($provider) . ' account connected successfully! Automatically fetching your repositories...');
        } catch (\Exception $e) {
            return redirect()->route('repositories.index')
                ->with('error', 'Failed to connect ' . ucfirst($provider) . ' account: ' . $e->getMessage());
        }
    }

    /**
     * Disconnect OAuth provider.
     */
    public function disconnect(string $provider): RedirectResponse
    {
        $this->validateProvider($provider);
        
        $deleted = OAuthToken::where('user_id', Auth::id())
            ->where('provider', $provider)
            ->delete();
            
        if ($deleted) {
            return redirect()->route('repositories.index')
                ->with('success', ucfirst($provider) . ' account disconnected successfully!');
        }
        
        return redirect()->route('repositories.index')
            ->with('error', 'No ' . ucfirst($provider) . ' account found to disconnect.');
    }

    /**
     * Validate the OAuth provider.
     */
    private function validateProvider(string $provider): void
    {
        if (!in_array($provider, ['github', 'gitlab', 'bitbucket'])) {
            abort(404, 'Invalid OAuth provider');
        }
    }

    /**
     * Get provider-specific OAuth scopes.
     */
    private function getProviderScopes(string $provider): array
    {
        return match ($provider) {
            // Include read:org so we can list all org repos (private + public)
            'github' => ['repo', 'read:org', 'user:email'],
            'gitlab' => ['api', 'read_user', 'read_repository'],
            'bitbucket' => ['repository', 'account'],
            default => [],
        };
    }
}
