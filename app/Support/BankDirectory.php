<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Directory of supported Bank SONIC-ZK and external Indonesian BI-FAST destination institutions.
 */
final class BankDirectory
{
    public const string INTERNAL_BANK_CODE = 'SONIC';

    public const int EXTERNAL_TRANSFER_FEE = 2_500;

    /**
     * Retrieve all supported destination banks keyed by bank code.
     *
     * @return array<string, array{code: string, name: string, rail: string, fee: int}>
     */
    public static function all(): array
    {
        return [
            'SONIC' => [
                'code' => 'SONIC',
                'name' => 'Bank SONIC-ZK',
                'rail' => 'SONIC-ZK Instant',
                'fee' => 0,
            ],
            'BCA' => [
                'code' => 'BCA',
                'name' => 'Bank Central Asia (BCA)',
                'rail' => 'BI-FAST',
                'fee' => self::EXTERNAL_TRANSFER_FEE,
            ],
            'MANDIRI' => [
                'code' => 'MANDIRI',
                'name' => 'Bank Mandiri',
                'rail' => 'BI-FAST',
                'fee' => self::EXTERNAL_TRANSFER_FEE,
            ],
            'BNI' => [
                'code' => 'BNI',
                'name' => 'Bank Negara Indonesia (BNI)',
                'rail' => 'BI-FAST',
                'fee' => self::EXTERNAL_TRANSFER_FEE,
            ],
            'BRI' => [
                'code' => 'BRI',
                'name' => 'Bank Rakyat Indonesia (BRI)',
                'rail' => 'BI-FAST',
                'fee' => self::EXTERNAL_TRANSFER_FEE,
            ],
            'JAGO' => [
                'code' => 'JAGO',
                'name' => 'Bank Jago',
                'rail' => 'BI-FAST',
                'fee' => self::EXTERNAL_TRANSFER_FEE,
            ],
        ];
    }

    /**
     * Look up metadata for a bank code, falling back to SONIC when unknown.
     *
     * @return array{code: string, name: string, rail: string, fee: int}
     */
    public static function find(string $code): array
    {
        $normalized = strtoupper(trim($code));

        return self::all()[$normalized] ?? self::all()[self::INTERNAL_BANK_CODE];
    }

    /**
     * Determine whether a bank code belongs to the internal Bank SONIC-ZK ledger.
     */
    public static function isInternal(string $code): bool
    {
        return strtoupper(trim($code)) === self::INTERNAL_BANK_CODE;
    }

    /**
     * Retrieve the transfer fee in IDR for a destination bank code.
     */
    public static function feeFor(string $code): int
    {
        return self::find($code)['fee'];
    }

    /**
     * List all valid bank codes for validation rules.
     *
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_keys(self::all());
    }
}
