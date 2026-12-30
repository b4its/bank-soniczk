<?php

declare(strict_types=1);

use App\Enums\TransferStatus;
use App\Models\BankAccount;
use App\Models\Transfer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('completes the full three-step internal money transfer flow with PIN authorization and receipt', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $siti = User::query()->where('email', 'siti@banksonic.test')->firstOrFail();
    $rakaChecking = $raka->primaryAccount;
    $sitiChecking = $siti->primaryAccount;
    $token = 'banksonic-transfer-flow-token';

    $this->actingAs($raka)
        ->get(route('transfers.create'))
        ->assertOk()
        ->assertSee('STEP 01 / 03 — TRANSFER ORDER')
        ->assertSee('Transfer Money.');

    $response = $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->post(route('transfers.store'), [
            '_token' => $token,
            'source_account_id' => $rakaChecking->id,
            'transfer_type' => 'internal',
            'recipient_bank_code' => 'SONIC',
            'recipient_account_number' => $sitiChecking->account_number,
            'amount' => 1_250_000,
            'note' => 'Prototype milestone 2',
        ]);

    $transfer = Transfer::query()->latest('id')->firstOrFail();

    $response->assertRedirect(route('transfers.authorize.show', $transfer));

    $this->actingAs($raka)
        ->get(route('transfers.authorize.show', $transfer))
        ->assertOk()
        ->assertSee('STEP 02 / 03 — PRIVATE AUTHORIZATION VAULT')
        ->assertSee('Siti Nurhaliza')
        ->assertSee('data-transfer-status-url', false);

    $this->actingAs($raka)
        ->getJson(route('transfers.status', $transfer))
        ->assertOk()
        ->assertJson(['status' => 'pending_authorization']);

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->post(route('transfers.authorize.store', $transfer), [
            '_token' => $token,
            'pin' => '999999',
        ])
        ->assertSessionHasErrors(['pin']);

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->post(route('transfers.authorize.store', $transfer), [
            '_token' => $token,
            'pin' => '123456',
        ])
        ->assertRedirect(route('transfers.show', $transfer));

    $this->actingAs($raka)
        ->get(route('transfers.show', $transfer))
        ->assertOk()
        ->assertSee('✓ AUTHORIZED & SETTLED')
        ->assertSee('Rp 1.250.000')
        ->assertSee('Replay Voice Readout');

    expect($rakaChecking->fresh()->balance)->toBe(23_500_000)
        ->and($sitiChecking->fresh()->balance)->toBe(9_650_000)
        ->and($transfer->fresh()->status)->toBe(TransferStatus::Completed);
});

it('handles external BI-FAST transfers, transfer cancellation, and cross-user isolation', function (): void {
    $sender = User::factory()->create();
    $otherUser = User::factory()->create();
    $account = BankAccount::factory()->for($sender)->create(['balance' => 3_000_000]);
    $otherTransfer = Transfer::factory()->for($otherUser)->create();
    $token = 'banksonic-external-flow-token';

    $this->actingAs($sender)
        ->withSession(['_token' => $token])
        ->post(route('transfers.store'), [
            '_token' => $token,
            'source_account_id' => $account->id,
            'transfer_type' => 'external',
            'recipient_bank_code' => 'BCA',
            'recipient_account_number' => '5210489210',
            'recipient_name' => 'Budi Santoso',
            'amount' => 300_000,
        ])->assertRedirect();

    $pending = Transfer::query()->where('user_id', $sender->id)->latest('id')->firstOrFail();

    $this->actingAs($sender)
        ->withSession(['_token' => $token])
        ->post(route('transfers.cancel', $pending), ['_token' => $token])
        ->assertRedirect(route('transfers.show', $pending));

    expect($pending->fresh()->status)->toBe(TransferStatus::Cancelled)
        ->and($account->fresh()->balance)->toBe(3_000_000);

    $this->actingAs($sender)
        ->get(route('transfers.authorize.show', $otherTransfer))
        ->assertNotFound();

    $this->actingAs($sender)
        ->get(route('transfers.show', $otherTransfer))
        ->assertNotFound();

    $this->actingAs($sender)
        ->get(route('transfers.index'))
        ->assertOk()
        ->assertSee('Budi Santoso');
});

it('renders prefilled saved recipient holder name as readonly and enforces system-resolved holder name server-side', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $budiSaved = $raka->recipients()->where('bank_code', 'BCA')->firstOrFail();
    $sitiSaved = $raka->recipients()->where('account_number', '884020487712')->firstOrFail();
    $token = 'banksonic-readonly-recipient-token';

    $this->actingAs($raka)
        ->get(route('transfers.create', ['recipient' => $budiSaved->id]))
        ->assertOk()
        ->assertSee('SYSTEM RESOLVED · READONLY')
        ->assertSee('readonly', false)
        ->assertSee('value="'.$budiSaved->account_holder_name.'"', false);

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->post(route('transfers.store'), [
            '_token' => $token,
            'source_account_id' => $raka->primaryAccount->id,
            'transfer_type' => 'external',
            'selected_recipient_id' => $budiSaved->id,
            'recipient_bank_code' => 'BCA',
            'recipient_account_number' => $budiSaved->account_number,
            'recipient_name' => 'Tampered Name Should Be Ignored',
            'amount' => 150_000,
        ])->assertRedirect();

    $externalTransfer = Transfer::query()->where('user_id', $raka->id)->latest('id')->firstOrFail();
    expect($externalTransfer->recipient_name)->toBe('Budi Santoso');

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->post(route('transfers.store'), [
            '_token' => $token,
            'source_account_id' => $raka->primaryAccount->id,
            'transfer_type' => 'internal',
            'selected_recipient_id' => $sitiSaved->id,
            'recipient_bank_code' => 'SONIC',
            'recipient_account_number' => $sitiSaved->account_number,
            'recipient_name' => 'Tampered Internal Name',
            'amount' => 200_000,
        ])->assertRedirect();

    $internalTransfer = Transfer::query()->where('user_id', $raka->id)->latest('id')->firstOrFail();
    expect($internalTransfer->recipient_name)->toBe('Siti Nurhaliza');
});
