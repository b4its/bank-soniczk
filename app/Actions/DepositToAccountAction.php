<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\LedgerCategory;
use App\Enums\LedgerDirection;
use App\Exceptions\TransferException;
use App\Models\BankAccount;
use App\Models\LedgerTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Credits a top-up deposit into an active user-owned bank account atomically.
 */
final class DepositToAccountAction
{
    public const int MIN_DEPOSIT = 10_000;

    public function handle(
        User $user,
        BankAccount $account,
        int $amount,
        string $sourceLabel = 'Instant Top-Up Deposit',
    ): LedgerTransaction {
        if ($account->user_id !== $user->id) {
            throw new TransferException('You do not own this bank account.');
        }

        if ($amount < self::MIN_DEPOSIT) {
            throw new TransferException('Minimum deposit amount is Rp 10.000.');
        }

        return DB::transaction(function () use ($account, $amount, $sourceLabel): LedgerTransaction {
            /** @var BankAccount $lockedAccount */
            $lockedAccount = BankAccount::query()
                ->whereKey($account->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedAccount->isActive()) {
                throw new TransferException('Cannot deposit into a frozen account.');
            }

            $lockedAccount->balance += $amount;
            $lockedAccount->save();

            return LedgerTransaction::query()->create([
                'bank_account_id' => $lockedAccount->id,
                'direction' => LedgerDirection::Credit,
                'category' => LedgerCategory::Deposit,
                'amount' => $amount,
                'balance_after' => $lockedAccount->balance,
                'counterparty_name' => $sourceLabel,
                'counterparty_bank' => 'Bank SONIC-ZK Clearing',
                'counterparty_account' => '884000000001',
                'reference_code' => 'DEP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'description' => $sourceLabel,
                'occurred_at' => now(),
            ]);
        });
    }
}
