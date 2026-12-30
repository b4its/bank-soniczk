<?php

declare(strict_types=1);

use App\Enums\TransferStatus;
use App\Models\RemoteDevice;
use App\Models\Transfer;
use App\Models\User;
use App\Support\WebAuthnVerifier;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

it('pairs a soniczk remote device via bank QR payload and unique remote code', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();

    $pairing = RemoteDevice::issuePairingCode($raka, 'Eyewear Remote');

    $pairResponse = $this->postJson('/api/remote/pair-code', [
        'pairing_code' => "banksonic-pair:{$pairing->pairing_code}",
        'remote_code' => 'rmt-9f2c4a',
        'device_name' => 'SONIC-ZK Phone Remote',
    ])->assertOk();

    $token = (string) $pairResponse->json('token');
    expect($token)->not->toBeEmpty()
        ->and($pairResponse->json('snapshot.user.customer_code'))->toBe('SNK-88401')
        ->and($pairResponse->json('snapshot.device.remote_code'))->toBe('RMT-9F2C4A');

    $this->withToken($token)
        ->postJson('/api/remote/command', ['command' => 'toggle_privacy_shield'])
        ->assertOk()
        ->assertJsonPath('snapshot.user.privacy_shield', true);

    expect($raka->fresh()->privacy_shield)->toBeTrue();
});

it('registers a new customer via remote API with PIN and optional WebAuthn fingerprint and verifies subsequent fingerprint login', function (): void {
    $keyPair = openssl_pkey_new([
        'curve_name' => 'prime256v1',
        'private_key_type' => OPENSSL_KEYTYPE_EC,
    ]);
    expect($keyPair)->not->toBeFalse();

    $details = openssl_pkey_get_details($keyPair);
    $pemPublic = (string) $details['key'];
    $derLines = preg_replace('/-----BEGIN PUBLIC KEY-----|-----END PUBLIC KEY-----|\s+/', '', $pemPublic);
    $spkiBase64 = (string) $derLines;

    $registerResponse = $this->postJson('/api/remote/register', [
        'name' => 'Tania Maharani',
        'pin' => '246810',
        'remote_code' => 'RMT-4488AA',
        'fingerprint_credential_id' => 'cred-tania-001',
        'fingerprint_public_key' => $spkiBase64,
        'fingerprint_device_label' => 'Pixel Touch Sensor',
    ])->assertCreated();

    $registeredToken = (string) $registerResponse->json('token');
    expect($registeredToken)->not->toBeEmpty()
        ->and($registerResponse->json('snapshot.user.name'))->toBe('Tania Maharani')
        ->and($registerResponse->json('snapshot.user.fingerprint_count'))->toBe(1)
        ->and($registerResponse->json('snapshot.user.total_balance'))->toBe(5_000_000);

    $createdUser = User::query()->where('name', 'Tania Maharani')->firstOrFail();
    expect(Hash::check('246810', (string) $createdUser->transaction_pin))->toBeTrue();

    $challengeResp = $this->postJson('/api/remote/biometrics/challenge', [
        'remote_code' => 'RMT-4488AA',
    ])->assertOk();

    $challenge = (string) $challengeResp->json('challenge');
    expect($challengeResp->json('allow_credentials.0.id'))->toBe('cred-tania-001');

    $clientDataRaw = json_encode([
        'type' => 'webauthn.get',
        'challenge' => $challenge,
        'origin' => 'https://remote-soniczk.b4its.cloud',
    ], JSON_THROW_ON_ERROR);

    $authenticatorData = random_bytes(32).chr(0x01).pack('N', 1);
    $signedPayload = $authenticatorData.hash('sha256', $clientDataRaw, true);
    openssl_sign($signedPayload, $signature, $keyPair, OPENSSL_ALGO_SHA256);

    $verifyResp = $this->postJson('/api/remote/biometrics/verify', [
        'challenge' => $challenge,
        'credential_id' => 'cred-tania-001',
        'client_data_json' => WebAuthnVerifier::base64UrlEncode($clientDataRaw),
        'authenticator_data' => WebAuthnVerifier::base64UrlEncode($authenticatorData),
        'signature' => WebAuthnVerifier::base64UrlEncode($signature),
        'remote_code' => 'RMT-4488AA',
    ])->assertOk();

    expect($verifyResp->json('snapshot.user.customer_code'))->toBe($createdUser->customer_code);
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

it('issues a one-time web handoff URL that logs the customer directly into Bank SONIC-ZK dashboard', function (): void {
    $this->seed(DatabaseSeeder::class);
    $siti = User::query()->where('email', 'siti@banksonic.test')->firstOrFail();
    $paired = RemoteDevice::pairWithUser($siti, 'SONIC-ZK Remote', 'RMT-SSO1');

    $handoffResponse = $this->withToken($paired['plain_token'])
        ->postJson('/api/remote/web-handoff', ['target' => 'transfers'])
        ->assertOk();

    $path = (string) $handoffResponse->json('handoff_path');
    expect($path)->toStartWith('/remote/handoff/');

    $this->get($path)
        ->assertRedirect(route('transfers.create'));

    $this->assertAuthenticatedAs($siti);

    // One-time token cannot be replayed.
    auth()->logout();
    $this->get($path)
        ->assertRedirect(route('login'));
});

it('launches remote directly with single-use auto-pair token from authenticated Bank session', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();

    $response = $this->actingAs($raka)
        ->get(route('remote.launch'));

    $pairing = $raka->remoteDevices()->whereNull('paired_at')->latest('id')->firstOrFail();
    $expectedUrl = rtrim((string) config('services.soniczk_remote.url'), '/')."/?pair={$pairing->pairing_code}";

    $response->assertRedirect($expectedUrl);
});
