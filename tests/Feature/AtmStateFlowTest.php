<?php

declare(strict_types=1);

use App\Enums\LedgerCategory;
use App\Models\RemoteDevice;
use App\Models\User;
use App\Support\AtmStateMachine;
use Database\Seeders\DatabaseSeeder;

it('navigates the synchronized ATM dashboard menu between settings, cash withdrawal, and transfer', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $token = 'atm-nav-token';

    $this->actingAs($raka)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('CURRENT BALANCE')
        ->assertSee('Rp 39.750.000')
        ->assertSee('Back to Settings')
        ->assertSee('Cash Withdrawal')
        ->assertSee('Transfer');

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->post(route('atm.action'), ['_token' => $token, 'action' => 'left'])
        ->assertRedirect(route('security.edit'));

    // Returning to dashboard resets menu cleanly
    $this->actingAs($raka->fresh())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('BANK SONIC-ZK ATM MAIN MENU');

    $this->actingAs($raka->fresh())
        ->withSession(['_token' => $token])
        ->post(route('atm.action'), ['_token' => $token, 'action' => 'right'])
        ->assertRedirect(route('transfers.create'));
});

it('handles cash withdrawal verification cancellation branches accurately', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $token = 'atm-cancel-token';

    // Menu -> Cash Withdrawal (center) -> Rp 100.000 (center) -> Verify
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
        ->assertJsonPath('atm.prompt', 'Would you like to withdraw Rp 100.000 in cash?');

    // Center on verification -> No, return to previous step (withdraw_amount)
    $this->actingAs($raka->fresh())
        ->withSession(['_token' => $token])
        ->postJson(route('atm.action'), ['_token' => $token, 'action' => 'center'])
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_WITHDRAW_AMOUNT);

    // Select Rp 200.000 (right) -> Left on verification -> No, return to main menu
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

    // Step 1: Remote presses CENTER (Cash Withdrawal)
    $this->withToken($apiToken)
        ->postJson('/api/remote/command', ['command' => 'center'])
        ->assertOk()
        ->assertJsonPath('snapshot.atm.screen', AtmStateMachine::SCREEN_WITHDRAW_AMOUNT);

    // Verify Bank SONIC-ZK web /atm/state reflects the remote transition
    $this->actingAs($raka->fresh())
        ->getJson(route('atm.state'))
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_WITHDRAW_AMOUNT);

    // Step 2: Remote presses RIGHT (Rp 200.000) -> enters Verification
    $this->withToken($apiToken)
        ->postJson('/api/remote/command', ['command' => 'right'])
        ->assertOk()
        ->assertJsonPath('snapshot.atm.screen', AtmStateMachine::SCREEN_WITHDRAW_CONFIRM)
        ->assertJsonPath('snapshot.atm.pending_amount', 200_000);

    // Step 3: Remote presses RIGHT (Yes) -> enters processing message
    $procResp = $this->withToken($apiToken)
        ->postJson('/api/remote/command', ['command' => 'right'])
        ->assertOk()
        ->assertJsonPath('snapshot.atm.screen', AtmStateMachine::SCREEN_WITHDRAW_PROCESSING)
        ->assertJsonPath('snapshot.atm.prompt', 'Please wait, your cash is being processed');

    expect($raka->primaryAccount->fresh()->balance)->toBe(24_550_000)
        ->and($procResp->json('snapshot.recent_ledger.0.category'))->toBe(LedgerCategory::AtmWithdrawal->value);

    // Step 4: After processing interval, both endpoints show Transaction Complete
    $this->travel(3)->seconds();

    $this->actingAs($raka->fresh())
        ->getJson(route('atm.state'))
        ->assertOk()
        ->assertJsonPath('atm.screen', AtmStateMachine::SCREEN_WITHDRAW_COMPLETE)
        ->assertJsonPath('atm.title', 'TRANSACTION COMPLETE');

    // Step 5: Clicking any button (e.g., left) exits back to Main Menu with new balance
    $this->withToken($apiToken)
        ->postJson('/api/remote/command', ['command' => 'left'])
        ->assertOk()
        ->assertJsonPath('snapshot.atm.screen', AtmStateMachine::SCREEN_MENU)
        ->assertJsonPath('snapshot.atm.balance', 39_550_000);
});
