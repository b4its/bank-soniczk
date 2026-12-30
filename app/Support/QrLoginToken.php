<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Issues and verifies short-lived encrypted QR pass payloads for camera login.
 */
final class QrLoginToken
{
    private const string PAYLOAD_TYPE = 'soniczk_qr_login';

    public static function issue(User $user, int $ttlMinutes = 5): string
    {
        $payload = json_encode([
            'type' => self::PAYLOAD_TYPE,
            'user_id' => $user->id,
            'exp' => now()->addMinutes($ttlMinutes)->timestamp,
        ], JSON_THROW_ON_ERROR);

        return Crypt::encryptString($payload);
    }

    public static function verify(string $rawToken): ?User
    {
        $trimmed = trim($rawToken);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, 'soniczk-qr:')) {
            $trimmed = substr($trimmed, strlen('soniczk-qr:'));
        }

        try {
            $decoded = json_decode(Crypt::decryptString($trimmed), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            return null;
        }

        if (! is_array($decoded)) {
            return null;
        }

        if (($decoded['type'] ?? null) !== self::PAYLOAD_TYPE) {
            return null;
        }

        $expiresAt = $decoded['exp'] ?? null;
        $userId = $decoded['user_id'] ?? null;

        if (! is_int($expiresAt) || ! is_int($userId) || $expiresAt < now()->timestamp) {
            return null;
        }

        return User::query()->find($userId);
    }
}
