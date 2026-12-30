<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LedgerCategory;
use App\Enums\LedgerDirection;
use App\Models\BankAccount;
use App\Models\LedgerTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LedgerTransaction>
 */
class LedgerTransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_account_id' => BankAccount::factory(),
            'transfer_id' => null,
            'direction' => LedgerDirection::Credit,
            'category' => LedgerCategory::Deposit,
            'amount' => 1_000_000,
            'balance_after' => 11_000_000,
            'counterparty_name' => 'Bank SONIC-ZK Clearing',
            'counterparty_bank' => 'Bank SONIC-ZK',
            'counterparty_account' => '884000000001',
            'reference_code' => 'DEP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'description' => 'Initial funding deposit',
            'occurred_at' => now(),
        ];
    }
}
