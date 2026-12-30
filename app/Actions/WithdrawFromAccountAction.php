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
 * Atomically debits an active customer checking account for ATM cash withdrawal.
 */
final class WithdrawFromAccountAction
{
    public const int MIN_WITHDRAWAL = 50_000;

    /**
     * @return array{transaction: LedgerTransaction, nullifier: string}
     */
    public function handle(User $user, int $amount): array
    {
        if ($amount < self::MIN_WITHDRAWAL) {
            throw new TransferException('Minimum cash withdrawal is Rp 50.000.');
        }

        return DB::transaction(function () use ($user, $amount): array {
            /** @var BankAccount|null $lockedAccount */
            $lockedAccount = BankAccount::query()
                ->where('user_id', $user->id)
                ->orderByDesc('is_primary')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $lockedAccount || ! $lockedAccount->isActive()) {
                throw new TransferException('Primary checking account is unavailable or currently frozen.');
            }

            if ($lockedAccount->balance < $amount) {
                throw new TransferException('Insufficient balance for this cash withdrawal.');
            }

            $lockedAccount->balance -= $amount;
            $lockedAccount->save();

            $reference = 'ATM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            $nullifier = strtoupper(bin2hex(random_bytes(2))).'…'.strtoupper(bin2hex(random_bytes(2)));

            $transaction = LedgerTransaction::query()->create([
                'bank_account_id' => $lockedAccount->id,
                'direction' => LedgerDirection::Debit,
                'category' => LedgerCategory::AtmWithdrawal,
                'amount' => $amount,
                'balance_after' => $lockedAccount->balance,
                'counterparty_name' => 'ATM SONIC-ZK Cash',
                'counterparty_bank' => 'Bank SONIC-ZK ATM',
                'counterparty_account' => $lockedAccount->account_number,
                'reference_code' => $reference,
                'description' => "ATM cash withdrawal {$nullifier}",
                'occurred_at' => now(),
            ]);

            return [
                'transaction' => $transaction,
                'nullifier' => $nullifier,
            ];
        });
    }
}
