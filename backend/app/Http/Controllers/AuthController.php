<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * OAuth providers this app knows how to talk to.
     * Add more here in the future without changing other methods.
     */
    private const PROVIDERS = ['google', 'github'];

    /**
     * Providers that are supported AND actually have credentials configured.
     *
     * A provider with a blank client_id is not usable: Socialite happily builds
     * a redirect with an empty client_id and the provider answers with its own
     * error page ("Error 401: invalid_client" for Google), which the user cannot
     * recover from. Treating unconfigured as unavailable means the button is
     * hidden AND the route 404s, instead of a dead end.
     *
     * Static so the login view can ask without instantiating the controller.
     */
    public static function enabledProviders(): array
    {
        return array_values(array_filter(
            self::PROVIDERS,
            fn (string $provider) => filled(config("services.{$provider}.client_id"))
        ));
    }

    /**
     * Redirect the user to the OAuth provider's login page.
     * Route: GET /auth/{provider}
     * Example: GET /auth/google
     */
    public function redirect(string $provider)
    {
        // Guard against unsupported or unconfigured providers
        if (! \in_array($provider, self::enabledProviders(), true)) {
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
        // Guard against unsupported or unconfigured providers
        if (! \in_array($provider, self::enabledProviders(), true)) {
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
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
            ],
            [
                // These are filled in only when creating a new record
                'name' => $socialUser->getName(),
                'email' => $socialUser->getEmail(),
                'avatar' => $socialUser->getAvatar(),
            ]
        );

        // Update name and avatar in case they changed on provider side
        $user->update([
            'name' => $socialUser->getName(),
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
