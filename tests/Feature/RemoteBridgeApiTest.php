<?php

declare(strict_types=1);

use App\Enums\TransferStatus;
use App\Models\RemoteDevice;
use App\Models\Transfer;
use App\Models\User;
use App\Support\QrLoginToken;
use Database\Seeders\DatabaseSeeder;

it('pairs a soniczk remote device via 6-character pairing code or credentials and executes bridge commands', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();

    $pairing = RemoteDevice::issuePairingCode($raka, 'Eyewear Remote');

    $pairResponse = $this->postJson('/api/remote/pair-code', [
        'pairing_code' => $pairing->pairing_code,
        'device_name' => 'SONIC-ZK Phone Remote',
    ])->assertOk();

    $token = (string) $pairResponse->json('token');
    expect($token)->not->toBeEmpty()
        ->and($pairResponse->json('snapshot.user.customer_code'))->toBe('SNK-88401');

    $this->withToken($token)
        ->postJson('/api/remote/command', ['command' => 'toggle_privacy_shield'])
        ->assertOk()
        ->assertJsonPath('snapshot.user.privacy_shield', true);

    expect($raka->fresh()->privacy_shield)->toBeTrue();

    $qrPass = $this->withToken($token)
        ->postJson('/api/remote/qr-pass')
        ->assertOk();

    $verifiedUser = QrLoginToken::verify((string) $qrPass->json('qr_payload'));
    expect($verifiedUser?->id)->toBe($raka->id);
});

it('initiates and authorizes a bank transfer from the paired soniczk remote using 6-digit PIN', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $siti = User::query()->where('email', 'siti@banksonic.test')->firstOrFail();
    $sitiRecipient = $raka->recipients()->where('account_number', '884020487712')->firstOrFail();

    $credPair = $this->postJson('/api/remote/pair-credentials', [
        'email' => 'raka@banksonic.test',
        'password' => 'password',
    ])->assertOk();

    $token = (string) $credPair->json('token');

    $initResponse = $this->withToken($token)
        ->postJson('/api/remote/transfers/initiate', [
            'recipient_id' => $sitiRecipient->id,
            'amount' => 300_000,
            'note' => 'Remote clicker transfer',
        ])->assertCreated();

    $transferId = (int) $initResponse->json('transfer.id');

    $this->withToken($token)
        ->postJson("/api/remote/transfers/{$transferId}/authorize", [
            'pin' => '000000',
        ])
        ->assertUnprocessable();

    $this->withToken($token)
        ->postJson("/api/remote/transfers/{$transferId}/authorize", [
            'pin' => '123456',
        ])
        ->assertOk()
        ->assertJsonPath('transfer.status', TransferStatus::Completed->value);

    expect(Transfer::query()->findOrFail($transferId)->status)->toBe(TransferStatus::Completed)
        ->and($raka->primaryAccount->fresh()->balance)->toBe(24_450_000)
        ->and($siti->primaryAccount->fresh()->balance)->toBe(8_700_000);
});

it('rejects unauthenticated remote API calls and revokes tokens on disconnect', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();

    $this->getJson('/api/remote/snapshot')->assertUnauthorized();

    $paired = RemoteDevice::pairWithUser($raka);
    $token = $paired['plain_token'];

    $this->withToken($token)
        ->postJson('/api/remote/disconnect')
        ->assertOk();

    $this->withToken($token)
        ->getJson('/api/remote/snapshot')
        ->assertUnauthorized();
});
