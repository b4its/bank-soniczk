<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\LedgerCategory;
use App\Enums\LedgerDirection;
use App\Models\BankAccount;
use App\Models\LedgerTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens a new checking or savings vault account for a user with optional initial balance.
 */
final class CreateBankAccountAction
{
    public function handle(
        User $user,
        string $accountName,
        AccountType $type = AccountType::Checking,
        int $initialBalance = 0,
        bool $isPrimary = false,
        int $dailyLimit = 50_000_000,
    ): BankAccount {
        return DB::transaction(function () use ($user, $accountName, $type, $initialBalance, $isPrimary, $dailyLimit): BankAccount {
            $account = BankAccount::query()->create([
                'user_id' => $user->id,
                'account_number' => $this->generateUniqueAccountNumber(),
                'account_name' => $accountName,
                'account_type' => $type,
                'currency' => 'IDR',
                'balance' => max(0, $initialBalance),
                'daily_limit' => $dailyLimit,
                'is_primary' => $isPrimary,
                'status' => AccountStatus::Active,
            ]);

            if ($initialBalance > 0) {
                LedgerTransaction::query()->create([
                    'bank_account_id' => $account->id,
                    'direction' => LedgerDirection::Credit,
                    'category' => LedgerCategory::Deposit,
                    'amount' => $initialBalance,
                    'balance_after' => $initialBalance,
                    'counterparty_name' => 'Bank SONIC-ZK Opening Credit',
                    'counterparty_bank' => 'Bank SONIC-ZK',
                    'counterparty_account' => '884000000001',
                    'reference_code' => 'DEP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                    'description' => "Opening funding for {$accountName}",
                    'occurred_at' => now(),
                ]);
            }

            return $account;
        });
    }

    private function generateUniqueAccountNumber(): string
    {
        do {
            $suffix = str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT);
            $candidate = '8840'.$suffix;
        } while (BankAccount::query()->where('account_number', $candidate)->exists());

        return $candidate;
    }
}
