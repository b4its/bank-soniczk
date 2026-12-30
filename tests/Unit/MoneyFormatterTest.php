<?php

declare(strict_types=1);

use App\Support\MoneyFormatter;

it('formats IDR amounts and masks sensitive values when privacy shield is active', function (): void {
    expect(MoneyFormatter::idr(24_750_000))->toBe('Rp 24.750.000')
        ->and(MoneyFormatter::idr(24_750_000, masked: true))->toBe('Rp ••••••••')
        ->and(MoneyFormatter::signedIdr(500_000, 'debit'))->toBe('-Rp 500.000')
        ->and(MoneyFormatter::signedIdr(500_000, 'credit'))->toBe('+Rp 500.000')
        ->and(MoneyFormatter::accountNumber('884010293841'))->toBe('8840 1029 3841')
        ->and(MoneyFormatter::accountNumber('884010293841', masked: true))->toBe('•••• •••• 3841');
});
