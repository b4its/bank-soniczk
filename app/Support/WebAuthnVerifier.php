<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Generates one-time WebAuthn challenges and verifies platform biometric assertions via OpenSSL.
 */
final class WebAuthnVerifier
{
    private const string CHALLENGE_PREFIX = 'webauthn:challenge:';

    public static function issueChallenge(): string
    {
        $challenge = self::base64UrlEncode(random_bytes(32));
        Cache::put(self::CHALLENGE_PREFIX.$challenge, true, now()->addMinutes(5));

        return $challenge;
    }

    public static function consumeChallenge(string $challenge): bool
    {
        $normalized = trim($challenge);
        if ($normalized === '') {
            return false;
        }

        return (bool) Cache::pull(self::CHALLENGE_PREFIX.$normalized, false);
    }

    public static function spkiBase64ToPem(string $encoded): ?string
    {
        $der = self::base64DecodeFlexible($encoded);
        if ($der === null || $der === '') {
            return null;
        }

        $pem = "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($der), 64, "\n")
            ."-----END PUBLIC KEY-----\n";

        $resource = openssl_pkey_get_public($pem);
        if ($resource === false) {
            return null;
        }

        return $pem;
    }

    /**
     * @param  list<string>  $allowedOrigins
     */
    public static function verifyAssertion(
        string $publicKeyPem,
        string $expectedChallenge,
        string $clientDataJsonB64Url,
        string $authenticatorDataB64Url,
        string $signatureB64Url,
        array $allowedOrigins = [],
    ): bool {
        $clientDataRaw = self::base64DecodeFlexible($clientDataJsonB64Url);
        $authenticatorData = self::base64DecodeFlexible($authenticatorDataB64Url);
        $signature = self::base64DecodeFlexible($signatureB64Url);

        if ($clientDataRaw === null || $authenticatorData === null || $signature === null) {
            return false;
        }

        if (strlen($authenticatorData) < 37) {
            return false;
        }

        // WebAuthn User Present (UP) flag bit 0 must be set.
        if ((ord($authenticatorData[32]) & 0x01) === 0) {
            return false;
        }

        $clientData = json_decode($clientDataRaw, true);
        if (! is_array($clientData)) {
            return false;
        }

        if (($clientData['type'] ?? null) !== 'webauthn.get') {
            return false;
        }

        if (! hash_equals($expectedChallenge, (string) ($clientData['challenge'] ?? ''))) {
            return false;
        }

        $origin = (string) ($clientData['origin'] ?? '');
        if ($allowedOrigins !== [] && ! in_array($origin, $allowedOrigins, true)) {
            return false;
        }

        $signedPayload = $authenticatorData.hash('sha256', $clientDataRaw, true);

        return openssl_verify($signedPayload, $signature, $publicKeyPem, OPENSSL_ALGO_SHA256) === 1;
    }

    public static function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    public static function base64DecodeFlexible(string $value): ?string
    {
        $normalized = strtr(trim($value), '-_', '+/');
        $padding = strlen($normalized) % 4;
        if ($padding !== 0) {
            $normalized .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($normalized, true);

        return $decoded === false ? null : $decoded;
    }
}
