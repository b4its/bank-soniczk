<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\WebauthnCredentialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'credential_id',
    'credential_id_hash',
    'public_key_pem',
    'device_label',
    'sign_count',
    'last_used_at',
])]
#[Hidden([
    'public_key_pem',
    'credential_id_hash',
])]
class WebauthnCredential extends Model
{
    /** @use HasFactory<WebauthnCredentialFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sign_count' => 'integer',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function findByCredentialId(string $credentialId): ?self
    {
        $hash = hash('sha256', trim($credentialId));

        return self::query()->with('user')->where('credential_id_hash', $hash)->first();
    }
}
