<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Exceptions\TransferException;
use App\Models\BankAccount;
use App\Models\Recipient;
use App\Models\Transfer;
use App\Models\User;
use App\Support\BankDirectory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Validates transfer parameters and stages a pending transfer awaiting ZKP/PIN authorization.
 */
final class InitiateTransferAction
{
    public const int MIN_TRANSFER = 10_000;

    /**
     * @param  array{
     *     source_account_id: int,
     *     transfer_type: string,
     *     own_destination_account_id?: int|null,
     *     recipient_bank_code?: string|null,
     *     recipient_account_number?: string|null,
     *     recipient_name?: string|null,
     *     selected_recipient_id?: int|null,
     *     amount: int,
     *     note?: string|null,
     *     save_recipient?: bool,
     * }  $payload
     */
    public function handle(User $user, array $payload): Transfer
    {
        $amount = (int) $payload['amount'];
        if ($amount < self::MIN_TRANSFER) {
            throw new TransferException('Minimum transfer amount is Rp 10.000.');
        }

        /** @var BankAccount|null $sourceAccount */
        $sourceAccount = $user->bankAccounts()->find($payload['source_account_id']);
        if (! $sourceAccount) {
            throw new TransferException('Selected source account was not found.');
        }

        if (! $sourceAccount->isActive()) {
            throw new TransferException('Source account is currently frozen.');
        }

        $transferType = TransferType::tryFrom($payload['transfer_type']) ?? TransferType::Internal;

        $destinationAccountId = null;
        $recipientBankCode = BankDirectory::INTERNAL_BANK_CODE;
        $recipientBankName = BankDirectory::find(BankDirectory::INTERNAL_BANK_CODE)['name'];
        $recipientAccountNumber = '';
        $recipientName = '';
        $fee = 0;

        if ($transferType === TransferType::OwnAccount) {
            $ownTargetId = (int) ($payload['own_destination_account_id'] ?? 0);
            /** @var BankAccount|null $destinationAccount */
            $destinationAccount = $user->bankAccounts()->find($ownTargetId);
            if (! $destinationAccount) {
                throw new TransferException('Selected destination vault or account was not found.');
            }
            if ($destinationAccount->id === $sourceAccount->id) {
                throw new TransferException('Source and destination accounts cannot be the same.');
            }
            if (! $destinationAccount->isActive()) {
                throw new TransferException('Destination account is currently frozen.');
            }

            $destinationAccountId = $destinationAccount->id;
            $recipientAccountNumber = $destinationAccount->account_number;
            $recipientName = "{$user->name} · {$destinationAccount->account_name}";
        } elseif ($transferType === TransferType::Internal) {
            $normalizedNumber = $this->normalizeAccountDigits((string) ($payload['recipient_account_number'] ?? ''));
            /** @var BankAccount|null $destinationAccount */
            $destinationAccount = BankAccount::query()
                ->with('user')
                ->where('account_number', $normalizedNumber)
                ->first();

            if (! $destinationAccount) {
                throw new TransferException('Bank SONIC-ZK destination account number was not found.');
            }
            if ($destinationAccount->id === $sourceAccount->id) {
                throw new TransferException('Source and destination accounts cannot be the same.');
            }
            if (! $destinationAccount->isActive()) {
                throw new TransferException('Destination Bank SONIC-ZK account is currently frozen.');
            }

            $destinationAccountId = $destinationAccount->id;
            $recipientAccountNumber = $destinationAccount->account_number;
            $recipientName = $destinationAccount->user?->name ?? trim((string) ($payload['recipient_name'] ?? 'SONIC-ZK Member'));
        } else {
            $bankMeta = BankDirectory::find((string) ($payload['recipient_bank_code'] ?? 'BCA'));
            if (BankDirectory::isInternal($bankMeta['code'])) {
                throw new TransferException('Choose an external bank institution for BI-FAST external transfers.');
            }

            $normalizedNumber = $this->normalizeAccountDigits((string) ($payload['recipient_account_number'] ?? ''));
            if (strlen($normalizedNumber) < 6) {
                throw new TransferException('Enter a valid destination account number.');
            }

            $recipientBankCode = $bankMeta['code'];
            $recipientBankName = $bankMeta['name'];
            $recipientAccountNumber = $normalizedNumber;

            $selectedRecipientId = isset($payload['selected_recipient_id']) ? (int) $payload['selected_recipient_id'] : null;
            $savedRecipient = null;
            if ($selectedRecipientId !== null) {
                $candidate = $user->recipients()->find($selectedRecipientId);
                if ($candidate !== null && $candidate->bank_code === $recipientBankCode && $candidate->account_number === $recipientAccountNumber) {
                    $savedRecipient = $candidate;
                }
            }
            if ($savedRecipient === null) {
                $savedRecipient = $user->recipients()
                    ->where('bank_code', $recipientBankCode)
                    ->where('account_number', $recipientAccountNumber)
                    ->first();
            }

            $recipientName = $savedRecipient !== null
                ? $savedRecipient->account_holder_name
                : trim((string) ($payload['recipient_name'] ?? ''));

            if ($recipientName === '') {
                throw new TransferException('Recipient full name is required.');
            }
            $fee = $bankMeta['fee'];
        }

        $totalDebit = $amount + $fee;
        if ($sourceAccount->balance < $totalDebit) {
            throw new TransferException('Insufficient available balance for transfer amount and admin fee.');
        }

        if ($amount > $sourceAccount->remainingDailyLimit()) {
            throw new TransferException('Transfer amount exceeds remaining daily transfer limit for this account.');
        }

        $note = filled($payload['note'] ?? null) ? trim((string) $payload['note']) : null;
        $saveRecipient = (bool) ($payload['save_recipient'] ?? false);

        return DB::transaction(function () use (
            $user,
            $sourceAccount,
            $destinationAccountId,
            $recipientBankCode,
            $recipientBankName,
            $recipientAccountNumber,
            $recipientName,
            $transferType,
            $amount,
            $fee,
            $totalDebit,
            $note,
            $saveRecipient,
        ): Transfer {
            if ($saveRecipient && $transferType !== TransferType::OwnAccount) {
                Recipient::query()->firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'bank_code' => $recipientBankCode,
                        'account_number' => $recipientAccountNumber,
                    ],
                    [
                        'bank_name' => $recipientBankName,
                        'account_holder_name' => $recipientName,
                        'is_favorite' => false,
                    ],
                );
            }

            return Transfer::query()->create([
                'user_id' => $user->id,
                'source_account_id' => $sourceAccount->id,
                'destination_account_id' => $destinationAccountId,
                'recipient_bank_code' => $recipientBankCode,
                'recipient_bank_name' => $recipientBankName,
                'recipient_account_number' => $recipientAccountNumber,
                'recipient_name' => $recipientName,
                'transfer_type' => $transferType,
                'amount' => $amount,
                'fee' => $fee,
                'total_debit' => $totalDebit,
                'note' => $note,
                'reference_code' => 'TRF-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'nullifier' => null,
                'idempotency_key' => (string) Str::uuid(),
                'status' => TransferStatus::PendingAuthorization,
                'authorized_at' => null,
            ]);
        });
    }

    private function normalizeAccountDigits(string $raw): string
    {
        return preg_replace('/\D+/', '', $raw) ?? $raw;
    }
}
