<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\LedgerCategory;
use App\Enums\LedgerDirection;
use App\Enums\TransferStatus;
use App\Exceptions\TransferException;
use App\Models\BankAccount;
use App\Models\LedgerTransaction;
use App\Models\Transfer;
use App\Models\User;
use App\Support\MoneyFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Authorizes a staged transfer using the user's 6-digit PIN and settles ledger balances atomically.
 */
final class ExecuteTransferAction
{
    public function handle(User $user, Transfer $transfer, string $pin): Transfer
    {
        if ($transfer->user_id !== $user->id) {
            throw new TransferException('You are not authorized to confirm this transfer.');
        }

        if (! $user->hasPinConfigured() || ! Hash::check($pin, (string) $user->transaction_pin)) {
            throw new TransferException('Invalid 6-digit transaction PIN.');
        }

        return DB::transaction(function () use ($user, $transfer): Transfer {
            /** @var Transfer $lockedTransfer */
            $lockedTransfer = Transfer::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedTransfer->isPendingAuthorization()) {
                throw new TransferException('This transfer has already been finalized or cancelled.');
            }

            $accountIds = array_values(array_filter([
                $lockedTransfer->source_account_id,
                $lockedTransfer->destination_account_id,
            ]));
            sort($accountIds);

            // Lock accounts in deterministic ascending ID order to avoid deadlocks on concurrent transfers.
            $lockedAccounts = BankAccount::query()
                ->whereIn('id', $accountIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var BankAccount|null $sourceAccount */
            $sourceAccount = $lockedAccounts->get($lockedTransfer->source_account_id);
            if (! $sourceAccount || ! $sourceAccount->isActive()) {
                throw new TransferException('Source account is unavailable or frozen.');
            }

            if ($sourceAccount->balance < $lockedTransfer->total_debit) {
                throw new TransferException('Insufficient balance to execute this transfer.');
            }

            if ($lockedTransfer->amount > $sourceAccount->remainingDailyLimit()) {
                throw new TransferException('Daily transfer limit exceeded for this account.');
            }

            /** @var BankAccount|null $destinationAccount */
            $destinationAccount = $lockedTransfer->destination_account_id !== null
                ? $lockedAccounts->get($lockedTransfer->destination_account_id)
                : null;

            if ($lockedTransfer->destination_account_id !== null && (! $destinationAccount || ! $destinationAccount->isActive())) {
                throw new TransferException('Destination account is unavailable or frozen.');
            }

            $now = now();
            $balanceAfterPrincipal = $sourceAccount->balance - $lockedTransfer->amount;

            LedgerTransaction::query()->create([
                'bank_account_id' => $sourceAccount->id,
                'transfer_id' => $lockedTransfer->id,
                'direction' => LedgerDirection::Debit,
                'category' => LedgerCategory::TransferOut,
                'amount' => $lockedTransfer->amount,
                'balance_after' => $balanceAfterPrincipal,
                'counterparty_name' => $lockedTransfer->recipient_name,
                'counterparty_bank' => $lockedTransfer->recipient_bank_name,
                'counterparty_account' => $lockedTransfer->recipient_account_number,
                'reference_code' => $lockedTransfer->reference_code,
                'description' => $lockedTransfer->note ?: "Transfer to {$lockedTransfer->recipient_name}",
                'occurred_at' => $now,
            ]);

            if ($lockedTransfer->fee > 0) {
                $balanceAfterFee = $balanceAfterPrincipal - $lockedTransfer->fee;
                LedgerTransaction::query()->create([
                    'bank_account_id' => $sourceAccount->id,
                    'transfer_id' => $lockedTransfer->id,
                    'direction' => LedgerDirection::Debit,
                    'category' => LedgerCategory::Fee,
                    'amount' => $lockedTransfer->fee,
                    'balance_after' => $balanceAfterFee,
                    'counterparty_name' => 'BI-FAST Network Fee',
                    'counterparty_bank' => $lockedTransfer->recipient_bank_name,
                    'counterparty_account' => $lockedTransfer->recipient_account_number,
                    'reference_code' => $lockedTransfer->reference_code,
                    'description' => 'BI-FAST external clearing fee ('.MoneyFormatter::idr($lockedTransfer->fee).')',
                    'occurred_at' => $now,
                ]);
            }

            $sourceAccount->balance -= $lockedTransfer->total_debit;
            $sourceAccount->save();

            if ($destinationAccount !== null) {
                $destinationAccount->balance += $lockedTransfer->amount;
                $destinationAccount->save();

                LedgerTransaction::query()->create([
                    'bank_account_id' => $destinationAccount->id,
                    'transfer_id' => $lockedTransfer->id,
                    'direction' => LedgerDirection::Credit,
                    'category' => LedgerCategory::TransferIn,
                    'amount' => $lockedTransfer->amount,
                    'balance_after' => $destinationAccount->balance,
                    'counterparty_name' => $user->name,
                    'counterparty_bank' => 'Bank SONIC-ZK',
                    'counterparty_account' => $sourceAccount->account_number,
                    'reference_code' => $lockedTransfer->reference_code,
                    'description' => $lockedTransfer->note ?: "Transfer from {$user->name}",
                    'occurred_at' => $now,
                ]);
            }

            $prefix = strtoupper(bin2hex(random_bytes(2)));
            $suffix = strtoupper(bin2hex(random_bytes(2)));

            $lockedTransfer->update([
                'nullifier' => "{$prefix}…{$suffix}",
                'status' => TransferStatus::Completed,
                'authorized_at' => $now,
            ]);

            return $lockedTransfer->fresh(['sourceAccount', 'destinationAccount']);
        });
    }
}
