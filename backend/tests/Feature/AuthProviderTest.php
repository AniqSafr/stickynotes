<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use Tests\TestCase;

/**
 * Covers the public routing surface and OAuth provider gating.
 *
 * Replaces the Laravel scaffold ExampleTest, which asserted GET / returns 200 —
 * untrue since the app added the redirect to notes.index, so it had been failing
 * silently in the Feature suite.
 *
 * No database needed: every path here redirects or renders before touching a model.
 */
class AuthProviderTest extends TestCase
{
    public function test_root_redirects_to_the_notes_index(): void
    {
        $this->get('/')->assertRedirect(route('notes.index'));
    }

    public function test_guests_hitting_a_protected_route_are_sent_to_login(): void
    {
        // Exercises the AuthenticationException handler in bootstrap/app.php,
        // which converts the default JSON 401 into a redirect.
        $this->get(route('notes.index'))->assertRedirect(route('login'));
    }

    public function test_enabled_providers_excludes_those_without_credentials(): void
    {
        config([
            'services.google.client_id' => null,
            'services.github.client_id' => 'gh-test-id',
        ]);

        $this->assertSame(['github'], AuthController::enabledProviders());
    }

    public function test_login_page_only_offers_configured_providers(): void
    {
        config([
            'services.google.client_id' => null,
            'services.github.client_id' => 'gh-test-id',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Continue with GitHub')
            ->assertDontSee('Continue with Google');
    }

    public function test_login_page_offers_a_provider_once_it_is_configured(): void
    {
        config([
            'services.google.client_id' => 'google-test-id',
            'services.github.client_id' => 'gh-test-id',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee('Continue with GitHub');
    }

    public function test_unconfigured_provider_route_returns_404(): void
    {
        // The regression this guards: previously the route only checked the
        // provider was *supported*, not *configured*, so /auth/google built a
        // redirect with an empty client_id and dumped the user on Google's own
        // "Error 401: invalid_client" page with no way back.
        config(['services.google.client_id' => null]);

        $this->get(route('auth.redirect', 'google'))->assertNotFound();
    }

    public function test_unknown_provider_returns_404(): void
    {
        $this->get('/auth/facebook')->assertNotFound();
    }

    public function test_login_page_warns_when_no_provider_is_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.github.client_id' => null,
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('No sign-in method is configured');
    }

    public function test_sessions_do_not_expire_on_inactivity(): void
    {
        // Asserts the EFFECTIVE config, which is what actually decides the
        // cookie expiry. phpunit.xml does not override SESSION_LIFETIME, so
        // this resolves through .env to the config/session.php default —
        // meaning it fails if either regresses to Laravel's stock 120 minutes.
        //
        // Deliberate decision: this is a single-user personal notes app, and a
        // 2-hour idle timeout meant signing in again on every visit.
        $this->assertGreaterThanOrEqual(525600, config('session.lifetime'));

        // The other half of "log in once": false keeps the cookie across a
        // browser restart. True would sign the user out on every quit no
        // matter how long the lifetime is.
        $this->assertFalse(config('session.expire_on_close'));
    }

    // Deliberately NOT testing config('session.driver') here: phpunit.xml pins
    // SESSION_DRIVER=array for the test run, so any such assertion would pass
    // regardless of the committed default and prove nothing. The 'file' default
    // in config/session.php is documented there instead.
}
