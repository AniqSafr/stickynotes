<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 *
 * Rewritten to match this project's schema. The stock scaffold generated
 * `password`, `email_verified_at` and `remember_token`, none of which exist:
 * create_users_table dropped all three because auth is OAuth-only (Socialite),
 * so every User::factory() call would have failed on a missing column. That is
 * why no test had ever created a user.
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'avatar' => null,
            'provider' => 'github',
            'provider_id' => (string) fake()->unique()->numberBetween(1000, 999999),
        ];
    }
}
