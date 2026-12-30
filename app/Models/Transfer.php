<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransferStatus;
use App\Enums\TransferType;
use Database\Factories\TransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'source_account_id',
    'destination_account_id',
    'recipient_bank_code',
    'recipient_bank_name',
    'recipient_account_number',
    'recipient_name',
    'transfer_type',
    'amount',
    'fee',
    'total_debit',
    'note',
    'reference_code',
    'nullifier',
    'idempotency_key',
    'status',
    'authorized_at',
])]
class Transfer extends Model
{
    /** @use HasFactory<TransferFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transfer_type' => TransferType::class,
            'status' => TransferStatus::class,
            'amount' => 'integer',
            'fee' => 'integer',
            'total_debit' => 'integer',
            'authorized_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<BankAccount, $this>
     */
    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'source_account_id');
    }

    /**
     * @return BelongsTo<BankAccount, $this>
     */
    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'destination_account_id');
    }

    /**
     * @return HasMany<LedgerTransaction, $this>
     */
    public function ledgerTransactions(): HasMany
    {
        return $this->hasMany(LedgerTransaction::class);
    }

    public function isPendingAuthorization(): bool
    {
        return $this->status === TransferStatus::PendingAuthorization;
    }

    public function isCompleted(): bool
    {
        return $this->status === TransferStatus::Completed;
    }
}
