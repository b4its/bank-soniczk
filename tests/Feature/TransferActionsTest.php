<?php

declare(strict_types=1);

use App\Actions\CancelTransferAction;
use App\Actions\CreateBankAccountAction;
use App\Actions\DepositToAccountAction;
use App\Actions\ExecuteTransferAction;
use App\Actions\InitiateTransferAction;
use App\Enums\AccountType;
use App\Enums\LedgerDirection;
use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Exceptions\TransferException;
use App\Models\BankAccount;
use App\Models\User;

it('executes an internal transfer atomically between sender and recipient accounts', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create(['name' => 'Siti Nurhaliza']);

    $senderAccount = BankAccount::factory()->for($sender)->create([
        'account_number' => '884010000001',
        'balance' => 5_000_000,
    ]);
    $recipientAccount = BankAccount::factory()->for($recipient)->create([
        'account_number' => '884020000002',
        'balance' => 1_000_000,
    ]);

    $transfer = app(InitiateTransferAction::class)->handle($sender, [
        'source_account_id' => $senderAccount->id,
        'transfer_type' => TransferType::Internal->value,
        'recipient_bank_code' => 'SONIC',
        'recipient_account_number' => '8840 2000 0002',
        'amount' => 750_000,
        'note' => 'Design sprint invoice',
        'save_recipient' => true,
    ]);

    expect($transfer->status)->toBe(TransferStatus::PendingAuthorization)
        ->and($transfer->fee)->toBe(0)
        ->and($transfer->total_debit)->toBe(750_000)
        ->and($sender->recipients()->count())->toBe(1);

    $completed = app(ExecuteTransferAction::class)->handle($sender, $transfer, '123456');

    expect($completed->status)->toBe(TransferStatus::Completed)
        ->and($completed->nullifier)->toMatch('/^[0-9A-F]{4}…[0-9A-F]{4}$/')
        ->and($senderAccount->fresh()->balance)->toBe(4_250_000)
        ->and($recipientAccount->fresh()->balance)->toBe(1_750_000)
        ->and($senderAccount->ledgerTransactions()->first()->direction)->toBe(LedgerDirection::Debit)
        ->and($recipientAccount->ledgerTransactions()->first()->direction)->toBe(LedgerDirection::Credit);
});

it('charges BI-FAST fee for external transfers and prevents double execution or invalid PIN', function (): void {
    $sender = User::factory()->create();
    $senderAccount = BankAccount::factory()->for($sender)->create([
        'balance' => 2_000_000,
    ]);

    $transfer = app(InitiateTransferAction::class)->handle($sender, [
        'source_account_id' => $senderAccount->id,
        'transfer_type' => TransferType::External->value,
        'recipient_bank_code' => 'BCA',
        'recipient_account_number' => '5210489210',
        'recipient_name' => 'Budi Santoso',
        'amount' => 500_000,
    ]);

    expect($transfer->fee)->toBe(2_500)
        ->and($transfer->total_debit)->toBe(502_500);

    expect(fn () => app(ExecuteTransferAction::class)->handle($sender, $transfer, '000000'))
        ->toThrow(TransferException::class, 'Invalid 6-digit transaction PIN.');

    expect($senderAccount->fresh()->balance)->toBe(2_000_000);

    app(ExecuteTransferAction::class)->handle($sender, $transfer, '123456');

    expect($senderAccount->fresh()->balance)->toBe(1_497_500)
        ->and($senderAccount->ledgerTransactions()->count())->toBe(2);

    expect(fn () => app(ExecuteTransferAction::class)->handle($sender, $transfer->fresh(), '123456'))
        ->toThrow(TransferException::class, 'already been finalized');
});

it('supports own account transfers, cancellations, account creation, and deposits', function (): void {
    $user = User::factory()->create();
    $checking = app(CreateBankAccountAction::class)->handle(
        $user,
        'Primary Checking',
        AccountType::Checking,
        1_000_000,
        true,
    );
    $vault = app(CreateBankAccountAction::class)->handle(
        $user,
        'Savings Vault',
        AccountType::Savings,
        0,
        false,
    );

    app(DepositToAccountAction::class)->handle($user, $checking, 500_000, 'Cash top-up');
    expect($checking->fresh()->balance)->toBe(1_500_000);

    $pendingCancel = app(InitiateTransferAction::class)->handle($user, [
        'source_account_id' => $checking->id,
        'transfer_type' => TransferType::OwnAccount->value,
        'own_destination_account_id' => $vault->id,
        'amount' => 300_000,
    ]);

    $cancelled = app(CancelTransferAction::class)->handle($user, $pendingCancel);
    expect($cancelled->status)->toBe(TransferStatus::Cancelled)
        ->and($checking->fresh()->balance)->toBe(1_500_000);

    $vaultMove = app(InitiateTransferAction::class)->handle($user, [
        'source_account_id' => $checking->id,
        'transfer_type' => TransferType::OwnAccount->value,
        'own_destination_account_id' => $vault->id,
        'amount' => 400_000,
    ]);

    app(ExecuteTransferAction::class)->handle($user, $vaultMove, '123456');

    expect($checking->fresh()->balance)->toBe(1_100_000)
        ->and($vault->fresh()->balance)->toBe(400_000);
});

it('blocks transfers exceeding daily limits or from frozen accounts', function (): void {
    $user = User::factory()->create();
    $account = BankAccount::factory()->for($user)->create([
        'balance' => 10_000_000,
        'daily_limit' => 500_000,
    ]);

    expect(fn () => app(InitiateTransferAction::class)->handle($user, [
        'source_account_id' => $account->id,
        'transfer_type' => TransferType::External->value,
        'recipient_bank_code' => 'MANDIRI',
        'recipient_account_number' => '1370009481203',
        'recipient_name' => 'Dina Permata',
        'amount' => 600_000,
    ]))->toThrow(TransferException::class, 'daily transfer limit');

    $frozen = BankAccount::factory()->for($user)->frozen()->create([
        'balance' => 5_000_000,
    ]);

    expect(fn () => app(InitiateTransferAction::class)->handle($user, [
        'source_account_id' => $frozen->id,
        'transfer_type' => TransferType::External->value,
        'recipient_bank_code' => 'BCA',
        'recipient_account_number' => '5210489210',
        'recipient_name' => 'Budi Santoso',
        'amount' => 100_000,
    ]))->toThrow(TransferException::class, 'frozen');
});
