<?php

declare(strict_types=1);

namespace App\Enums;

enum LedgerCategory: string
{
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case Deposit = 'deposit';
    case Fee = 'fee';

    public function label(): string
    {
        return match ($this) {
            self::TransferOut => 'Outgoing Transfer',
            self::TransferIn => 'Incoming Transfer',
            self::Deposit => 'Account Deposit',
            self::Fee => 'Admin Fee',
        };
    }
}
