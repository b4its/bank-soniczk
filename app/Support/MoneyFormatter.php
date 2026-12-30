<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Formats integer IDR values and masks sensitive account identifiers for privacy mode.
 */
final class MoneyFormatter
{
    /**
     * Format an integer Rupiah amount using Indonesian dot thousands separators.
     */
    public static function idr(int $amount, bool $masked = false): string
    {
        if ($masked) {
            return 'Rp ••••••••';
        }

        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        return $prefix.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Format a signed ledger amount (+Rp or -Rp).
     */
    public static function signedIdr(int $amount, string $direction, bool $masked = false): string
    {
        if ($masked) {
            return $direction === 'credit' ? '+Rp ••••••' : '-Rp ••••••';
        }

        $sign = $direction === 'credit' ? '+' : '-';

        return $sign.self::idr(abs($amount));
    }

    /**
     * Group a 12-digit account number as 4-4-4 or mask all but the last 4 digits.
     */
    public static function accountNumber(string $accountNumber, bool $masked = false): string
    {
        $digits = preg_replace('/\D+/', '', $accountNumber) ?? $accountNumber;

        if ($masked) {
            $tail = strlen($digits) >= 4 ? substr($digits, -4) : $digits;

            return "•••• •••• {$tail}";
        }

        if (strlen($digits) === 12) {
            return trim(chunk_split($digits, 4, ' '));
        }

        return $accountNumber;
    }
}
