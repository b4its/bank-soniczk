<?php

declare(strict_types=1);

namespace Database\Factories;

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

    protected static ?string $pin;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'customer_code' => 'SNK-'.fake()->unique()->numerify('#####'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'transaction_pin' => static::$pin ??= Hash::make('123456'),
            'privacy_shield' => false,
            'eyewear_volume' => 65,
            'clicker_enabled' => true,
            'clicker_volume' => 50,
            'spatial_direction' => 'center',
            'auth_method' => 'pin',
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

    public function shielded(): static
    {
        return $this->state(fn (array $attributes) => [
            'privacy_shield' => true,
        ]);
    }
}
