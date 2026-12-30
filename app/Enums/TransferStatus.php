<?php

declare(strict_types=1);

namespace App\Enums;

enum TransferStatus: string
{
    case PendingAuthorization = 'pending_authorization';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::PendingAuthorization => 'Pending Authorization',
            self::Completed => 'Authorized & Settled',
            self::Cancelled => 'Cancelled',
            self::Failed => 'Failed',
        };
    }
}
