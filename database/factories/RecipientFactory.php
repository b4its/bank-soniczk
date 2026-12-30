<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Recipient;
use App\Models\User;
use App\Support\BankDirectory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recipient>
 */
class RecipientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $bank = BankDirectory::find('BCA');

        return [
            'user_id' => User::factory(),
            'bank_code' => $bank['code'],
            'bank_name' => $bank['name'],
            'account_number' => fake()->numerify('##########'),
            'account_holder_name' => fake()->name(),
            'alias' => null,
            'is_favorite' => false,
        ];
    }

    public function favorite(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_favorite' => true,
        ]);
    }

    public function internal(): static
    {
        $bank = BankDirectory::find(BankDirectory::INTERNAL_BANK_CODE);

        return $this->state(fn (array $attributes) => [
            'bank_code' => $bank['code'],
            'bank_name' => $bank['name'],
            'account_number' => '8840'.fake()->numerify('########'),
        ]);
    }
}
