<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

/**
 * Regression cover for the GitHub sign-up 500: GitHub may return a null name
 * and/or null email, and the email may already belong to a Google user.
 */
class OAuthCallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.github.client_id' => 'gh-test-id']);
    }

    private function fakeGithubUser(array $attrs): void
    {
        $user = (new SocialiteUser)->map(array_merge([
            'id' => '123',
            'nickname' => 'octocat',
            'name' => null,
            'email' => null,
            'avatar' => 'https://example.com/a.png',
        ], $attrs));

        Socialite::shouldReceive('driver->user')->andReturn($user);
    }

    public function test_github_user_without_name_or_email_can_sign_up(): void
    {
        $this->fakeGithubUser([]);

        $this->get('/auth/github/callback')->assertRedirect(route('notes.index'));

        $user = User::firstWhere('provider_id', '123');
        $this->assertSame('octocat', $user->name);
        $this->assertNull($user->email);
        $this->assertAuthenticatedAs($user);
    }

    public function test_returning_github_user_is_logged_in_without_duplicating(): void
    {
        $this->fakeGithubUser(['name' => 'Octo Cat', 'email' => 'o@example.com']);

        $this->get('/auth/github/callback');
        $this->get('/auth/github/callback')->assertRedirect(route('notes.index'));

        $this->assertSame(1, User::count());
        $this->assertSame('Octo Cat', User::first()->name);
    }

    public function test_email_already_used_by_another_provider_redirects_with_error(): void
    {
        User::create([
            'provider' => 'google', 'provider_id' => 'g1',
            'name' => 'Existing', 'email' => 'o@example.com',
        ]);
        $this->fakeGithubUser(['email' => 'o@example.com']);

        $this->get('/auth/github/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertSame(1, User::count());
        $this->assertGuest();
    }
}
