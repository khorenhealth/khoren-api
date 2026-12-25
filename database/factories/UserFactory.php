<?php

namespace Database\Factories;

use App\Enums\ProviderStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'google_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'type' => UserType::Patient,
            'status' => null,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the account belongs to a care provider.
     */
    public function provider(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => UserType::Provider,
            'status' => ProviderStatus::Pending,
        ]);
    }

    /**
     * Indicate that the provider has been approved by an admin.
     */
    public function approved(): static
    {
        return $this->provider()->state(fn (array $attributes) => [
            'status' => ProviderStatus::Approved,
        ]);
    }

    /**
     * Indicate that the provider has been rejected by an admin.
     */
    public function rejected(): static
    {
        return $this->provider()->state(fn (array $attributes) => [
            'status' => ProviderStatus::Rejected,
        ]);
    }

    /**
     * Indicate that the account belongs to an admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => UserType::Admin,
            'status' => null,
        ]);
    }
}
