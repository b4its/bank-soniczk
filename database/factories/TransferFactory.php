<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Models\BankAccount;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transfer>
 */
class TransferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = 500_000;
        $fee = 0;

        return [
            'user_id' => User::factory(),
            'source_account_id' => BankAccount::factory(),
            'destination_account_id' => null,
            'recipient_bank_code' => 'SONIC',
            'recipient_bank_name' => 'Bank SONIC-ZK',
            'recipient_account_number' => '8840'.fake()->numerify('########'),
            'recipient_name' => fake()->name(),
            'transfer_type' => TransferType::Internal,
            'amount' => $amount,
            'fee' => $fee,
            'total_debit' => $amount + $fee,
            'note' => 'Monthly settlement',
            'reference_code' => 'TRF-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'nullifier' => null,
            'idempotency_key' => (string) Str::uuid(),
            'status' => TransferStatus::PendingAuthorization,
            'authorized_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'nullifier' => '7B4C…92E1',
            'status' => TransferStatus::Completed,
            'authorized_at' => now(),
        ]);
    }
}
