<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Supported OAuth providers.
     * Add more here in the future without changing other methods.
     */
    private array $allowedProviders = ['google', 'github'];

    /**
     * Redirect the user to the OAuth provider's login page.
     * Route: GET /auth/{provider}
     * Example: GET /auth/google
     */
    public function redirect(string $provider)
    {
        // Guard against unsupported providers
        if (!in_array($provider, $this->allowedProviders)) {
            abort(404);
        }

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Handle the callback from the OAuth provider.
     * Route: GET /auth/{provider}/callback
     * Example: GET /auth/google/callback
     */
    public function callback(string $provider)
    {
        // Guard against unsupported providers
        if (!in_array($provider, $this->allowedProviders)) {
            abort(404);
        }

        try {
            // Fetch user info from provider
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            // If anything goes wrong (user denied, token expired, etc.)
            // redirect back to login with an error message
            return redirect()->route('login')
                ->with('error', 'Login failed. Please try again.');
        }

        // Find existing user or create a new one
        // firstOrCreate: looks for a match, creates if not found
        $user = User::firstOrCreate(
            [
                // These are the "find by" conditions
                'provider'    => $provider,
                'provider_id' => $socialUser->getId(),
            ],
            [
                // These are filled in only when creating a new record
                'name'   => $socialUser->getName(),
                'email'  => $socialUser->getEmail(),
                'avatar' => $socialUser->getAvatar(),
            ]
        );

        // Update name and avatar in case they changed on provider side
        $user->update([
            'name'   => $socialUser->getName(),
            'avatar' => $socialUser->getAvatar(),
        ]);

        // Log the user in and regenerate session
        // (session regeneration prevents session fixation attacks)
        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->intended(route('notes.index'));
    }

    /**
     * Log the user out.
     * Route: POST /logout
     */
    public function logout()
    {
        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    }
}