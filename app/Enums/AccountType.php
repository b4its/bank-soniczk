<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountType: string
{
    case Checking = 'checking';
    case Savings = 'savings';

    public function label(): string
    {
        return match ($this) {
            self::Checking => 'Primary Checking',
            self::Savings => 'Savings Vault',
        };
    }
}
