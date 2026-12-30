<?php

declare(strict_types=1);

use App\Support\BankDirectory;

it('resolves internal and external bank metadata and fees', function (): void {
    expect(BankDirectory::isInternal('SONIC'))->toBeTrue()
        ->and(BankDirectory::isInternal('sonic'))->toBeTrue()
        ->and(BankDirectory::isInternal('BCA'))->toBeFalse()
        ->and(BankDirectory::feeFor('SONIC'))->toBe(0)
        ->and(BankDirectory::feeFor('BCA'))->toBe(2500)
        ->and(BankDirectory::find('MANDIRI')['name'])->toBe('Bank Mandiri');
});
