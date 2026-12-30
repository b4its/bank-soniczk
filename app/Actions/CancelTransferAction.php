<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\TransferStatus;
use App\Exceptions\TransferException;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a staged transfer that has not yet been authorized.
 */
final class CancelTransferAction
{
    public function handle(User $user, Transfer $transfer): Transfer
    {
        if ($transfer->user_id !== $user->id) {
            throw new TransferException('You are not authorized to cancel this transfer.');
        }

        return DB::transaction(function () use ($transfer): Transfer {
            /** @var Transfer $lockedTransfer */
            $lockedTransfer = Transfer::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedTransfer->isPendingAuthorization()) {
                throw new TransferException('Only pending transfers can be cancelled.');
            }

            $lockedTransfer->update([
                'status' => TransferStatus::Cancelled,
            ]);

            return $lockedTransfer;
        });
    }
}
