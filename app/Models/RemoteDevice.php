<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\RemoteDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'device_name',
    'remote_code',
    'pairing_code',
    'api_token_hash',
    'last_command',
    'last_seen_at',
    'paired_at',
    'expires_at',
])]
#[Hidden([
    'api_token_hash',
])]
class RemoteDevice extends Model
{
    /** @use HasFactory<RemoteDeviceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'paired_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function issuePairingCode(User $user, string $deviceName = 'SONIC-ZK Remote'): self
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (self::query()->where('pairing_code', $code)->exists());

        return self::query()->create([
            'user_id' => $user->id,
            'device_name' => $deviceName,
            'pairing_code' => $code,
            'expires_at' => now()->addMinutes(15),
        ]);
    }

    /**
     * @return array{device: self, plain_token: string}
     */
    public static function pairWithUser(
        User $user,
        string $deviceName = 'SONIC-ZK Remote',
        ?string $remoteCode = null,
    ): array {
        $plainToken = Str::random(64);

        $device = self::query()->create([
            'user_id' => $user->id,
            'device_name' => $deviceName,
            'remote_code' => $remoteCode,
            'pairing_code' => null,
            'api_token_hash' => hash('sha256', $plainToken),
            'last_command' => 'paired',
            'last_seen_at' => now(),
            'paired_at' => now(),
            'expires_at' => null,
        ]);

        return [
            'device' => $device,
            'plain_token' => $plainToken,
        ];
    }

    public function activatePairing(string $deviceName = 'SONIC-ZK Remote', ?string $remoteCode = null): string
    {
        $plainToken = Str::random(64);

        $this->update([
            'device_name' => $deviceName,
            'remote_code' => $remoteCode,
            'pairing_code' => null,
            'api_token_hash' => hash('sha256', $plainToken),
            'last_command' => 'paired',
            'last_seen_at' => now(),
            'paired_at' => now(),
            'expires_at' => null,
        ]);

        return $plainToken;
    }

    public static function findByBearerToken(string $plainToken): ?self
    {
        if (trim($plainToken) === '') {
            return null;
        }

        return self::query()
            ->with('user')
            ->where('api_token_hash', hash('sha256', $plainToken))
            ->whereNotNull('paired_at')
            ->first();
    }

    public function isPaired(): bool
    {
        return $this->paired_at !== null;
    }
}
