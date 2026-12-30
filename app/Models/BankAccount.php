<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\TransferStatus;
use Database\Factories\BankAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'account_number',
    'account_name',
    'account_type',
    'currency',
    'balance',
    'daily_limit',
    'is_primary',
    'status',
])]
class BankAccount extends Model
{
    /** @use HasFactory<BankAccountFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'account_type' => AccountType::class,
            'status' => AccountStatus::class,
            'balance' => 'integer',
            'daily_limit' => 'integer',
            'is_primary' => 'boolean',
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
     * @return HasMany<Transfer, $this>
     */
    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'source_account_id');
    }

    /**
     * @return HasMany<Transfer, $this>
     */
    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'destination_account_id');
    }

    /**
     * @return HasMany<LedgerTransaction, $this>
     */
    public function ledgerTransactions(): HasMany
    {
        return $this->hasMany(LedgerTransaction::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    /**
     * @param  Builder<BankAccount>  $query
     * @return Builder<BankAccount>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('status', AccountStatus::Active);
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    public function todayOutgoingTotal(): int
    {
        return (int) $this->outgoingTransfers()
            ->where('status', TransferStatus::Completed)
            ->where('authorized_at', '>=', now()->startOfDay())
            ->sum('amount');
    }

    public function remainingDailyLimit(): int
    {
        return max(0, $this->daily_limit - $this->todayOutgoingTotal());
    }
}
