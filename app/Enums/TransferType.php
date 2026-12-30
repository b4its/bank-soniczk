<?php

declare(strict_types=1);

namespace App\Enums;

enum TransferType: string
{
    case Internal = 'internal';
    case External = 'external';
    case OwnAccount = 'own_account';

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'SONIC-ZK Instant',
            self::External => 'BI-FAST External',
            self::OwnAccount => 'Own Account Move',
        };
    }
}
