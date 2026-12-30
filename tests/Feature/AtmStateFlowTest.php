<?php

declare(strict_types=1);

use App\Enums\LedgerCategory;
use App\Models\RemoteDevice;
use App\Models\User;
use App\Support\AtmStateMachine;
use Database\Seeders\DatabaseSeeder;

it('navigates the synchronized ATM dashboard menu between pengaturan, tarik tunai, and transfer', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $token = 'atm-nav-token';

    $this->actingAs($raka)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('SALDO SAAT INI')
        ->assertSee('Rp 39.750.000')
        ->assertSee('Kembali ke Pengaturan')
        ->assertSee('Tarik Tunai')
        ->assertSee('Transfer');

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->post(route('atm.action'), ['_token' => $token, 'action' => 'left'])
        ->assertRedirect(route('security.edit'));

    // Returning to dashboard resets menu cleanly
    $this->actingAs($raka->fresh())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('MENU UTAMA ATM BANK SONIC-ZK');

    $this->actingAs($raka->fresh())
        ->withSession(['_token' => $token])
        ->post(route('atm.action'), ['_token' => $token, 'action' => 'right'])
        ->assertRedirect(route('transfers.create'));
});

it('handles tarik tunai verification cancellation branches accurately', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $token = 'atm-cancel-token';

    // Menu -> Tarik Tunai (center) -> Rp 100.000 (center) -> Verifikasi
    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->postJson(route('atm.action'), ['_token' => $token, 'action' => 'center'])
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_WITHDRAW_AMOUNT);

    $this->actingAs($raka->fresh())
        ->withSession(['_token' => $token])
        ->postJson(route('atm.action'), ['_token' => $token, 'action' => 'center'])
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_WITHDRAW_CONFIRM)
        ->assertJsonPath('atm.pending_amount', 100_000)
        ->assertJsonPath('atm.prompt', 'Apakah Anda ingin menarik tunai sebesar Rp 100.000?');

    // Tengah pada verifikasi -> Tidak, kembali ke sesi sebelumnya (withdraw_amount)
    $this->actingAs($raka->fresh())
        ->withSession(['_token' => $token])
        ->postJson(route('atm.action'), ['_token' => $token, 'action' => 'center'])
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_WITHDRAW_AMOUNT);

    // Pilih Rp 200.000 (right) -> Kiri pada verifikasi -> Tidak, kembali ke menu pertama
    $this->actingAs($raka->fresh())
        ->withSession(['_token' => $token])
        ->postJson(route('atm.action'), ['_token' => $token, 'action' => 'right'])
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_WITHDRAW_CONFIRM)
        ->assertJsonPath('atm.pending_amount', 200_000);

    $this->actingAs($raka->fresh())
        ->withSession(['_token' => $token])
        ->postJson(route('atm.action'), ['_token' => $token, 'action' => 'left'])
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_MENU);
});

it('executes ATM withdrawal end-to-end synchronized between soniczk remote API and banksonic dashboard', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $paired = RemoteDevice::pairWithUser($raka, 'SONIC-ZK Synced Remote', 'RMT-ATM1');
    $apiToken = $paired['plain_token'];

    // Step 1: Remote presses TENGAH (Tarik Tunai)
    $this->withToken($apiToken)
        ->postJson('/api/remote/command', ['command' => 'center'])
        ->assertOk()
        ->assertJsonPath('snapshot.atm.screen', AtmStateMachine::SCREEN_WITHDRAW_AMOUNT);

    // Verify Bank SONIC-ZK web /atm/state reflects the remote transition
    $this->actingAs($raka->fresh())
        ->getJson(route('atm.state'))
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_WITHDRAW_AMOUNT);

    // Step 2: Remote presses KANAN (Rp 200.000) -> enters Verifikasi
    $this->withToken($apiToken)
        ->postJson('/api/remote/command', ['command' => 'right'])
        ->assertOk()
        ->assertJsonPath('snapshot.atm.screen', AtmStateMachine::SCREEN_WITHDRAW_CONFIRM)
        ->assertJsonPath('snapshot.atm.pending_amount', 200_000);

    // Step 3: Remote presses KANAN (Iya) -> enters processing message
    $procResp = $this->withToken($apiToken)
        ->postJson('/api/remote/command', ['command' => 'right'])
        ->assertOk()
        ->assertJsonPath('snapshot.atm.screen', AtmStateMachine::SCREEN_WITHDRAW_PROCESSING)
        ->assertJsonPath('snapshot.atm.prompt', 'Mohon menunggu, uang anda sedang kami proses');

    expect($raka->primaryAccount->fresh()->balance)->toBe(24_550_000)
        ->and($procResp->json('snapshot.recent_ledger.0.category'))->toBe(LedgerCategory::AtmWithdrawal->value);

    // Step 4: After processing interval, both endpoints show Transaksi Selesai
    $this->travel(3)->seconds();

    $this->actingAs($raka->fresh())
        ->getJson(route('atm.state'))
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_WITHDRAW_COMPLETE)
        ->assertJsonPath('atm.title', 'TRANSAKSI ANDA SELESAI');

    // Step 5: Clicking any button (e.g., left) exits back to Menu Utama with new balance
    $this->withToken($apiToken)
        ->postJson('/api/remote/command', ['command' => 'left'])
        ->assertOk()
        ->assertJsonPath('snapshot.atm.screen', AtmStateMachine::SCREEN_MENU)
        ->assertJsonPath('snapshot.atm.balance', 39_550_000);
});
