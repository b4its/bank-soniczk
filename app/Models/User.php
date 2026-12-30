<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'customer_code',
    'transaction_pin',
    'privacy_shield',
    'eyewear_volume',
    'clicker_enabled',
    'clicker_volume',
    'spatial_direction',
    'auth_method',
    'atm_screen',
    'atm_pending_amount',
    'atm_processing_until',
    'atm_last_reference',
    'atm_last_nullifier',
    'atm_last_amount',
])]
#[Hidden([
    'password',
    'remember_token',
    'transaction_pin',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'transaction_pin' => 'hashed',
            'privacy_shield' => 'boolean',
            'eyewear_volume' => 'integer',
            'clicker_enabled' => 'boolean',
            'clicker_volume' => 'integer',
            'atm_pending_amount' => 'integer',
            'atm_last_amount' => 'integer',
            'atm_processing_until' => 'datetime',
        ];
    }

    /**
     * @return HasMany<BankAccount, $this>
     */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class)->orderByDesc('is_primary')->orderBy('id');
    }

    /**
     * @return HasOne<BankAccount, $this>
     */
    public function primaryAccount(): HasOne
    {
        return $this->hasOne(BankAccount::class)->where('is_primary', true);
    }

    /**
     * @return HasMany<Recipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(Recipient::class)->orderByDesc('is_favorite')->orderBy('account_holder_name');
    }

    /**
     * @return HasMany<Transfer, $this>
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class)->latest('created_at')->latest('id');
    }

    /**
     * @return HasManyThrough<LedgerTransaction, BankAccount, $this>
     */
    public function ledgerTransactions(): HasManyThrough
    {
        return $this->hasManyThrough(LedgerTransaction::class, BankAccount::class);
    }

    /**
     * @return HasMany<RemoteDevice, $this>
     */
    public function remoteDevices(): HasMany
    {
        return $this->hasMany(RemoteDevice::class)->latest('updated_at')->latest('id');
    }

    /**
     * @return HasMany<WebauthnCredential, $this>
     */
    public function webauthnCredentials(): HasMany
    {
        return $this->hasMany(WebauthnCredential::class)->latest('id');
    }

    public function totalBalance(): int
    {
        return (int) $this->bankAccounts()->sum('balance');
    }

    public function hasPinConfigured(): bool
    {
        return filled($this->transaction_pin);
    }
}
