<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankAccount>
 */
class BankAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'account_number' => '8840'.fake()->unique()->numerify('########'),
            'account_name' => 'Primary Checking',
            'account_type' => AccountType::Checking,
            'currency' => 'IDR',
            'balance' => 10_000_000,
            'daily_limit' => 50_000_000,
            'is_primary' => true,
            'status' => AccountStatus::Active,
        ];
    }

    public function savings(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_name' => 'Sonic Savings Vault',
            'account_type' => AccountType::Savings,
            'is_primary' => false,
        ]);
    }

    public function frozen(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccountStatus::Frozen,
        ]);
    }
}
