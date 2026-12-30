<?php

declare(strict_types=1);

use App\Enums\AccountStatus;
use App\Models\BankAccount;
use App\Models\Recipient;
use App\Models\RemoteDevice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('renders dashboard, accounts, recipients, and ledger for authenticated customers', function (): void {
    $this->seed(DatabaseSeeder::class);
    $user = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Rp 39.750.000')
        ->assertSee('Primary Checking')
        ->assertSee('Sonic Savings Vault');

    $this->actingAs($user)
        ->get(route('accounts.index'))
        ->assertOk()
        ->assertSee('8840 1029 3841');

    $this->actingAs($user)
        ->get(route('recipients.index'))
        ->assertOk()
        ->assertSee('Siti Nurhaliza');

    $this->actingAs($user)
        ->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('December Payroll Credit');
});

it('toggles privacy shield balance masking and eye icon states across dashboard', function (): void {
    $user = User::factory()->create();
    BankAccount::factory()->for($user)->create(['balance' => 12_500_000]);
    $token = 'banksonic-shield-token';

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-eye-state="open"', false)
        ->assertSee('data-eye-open', false)
        ->assertDontSee('data-eye-closed', false);

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('privacy-shield.toggle'), ['_token' => $token])
        ->assertRedirect();

    expect($user->fresh()->privacy_shield)->toBeTrue();

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Rp ••••••••')
        ->assertDontSee('Rp 12.500.000')
        ->assertSee('data-eye-state="closed"', false)
        ->assertSee('data-eye-closed', false)
        ->assertDontSee('data-eye-open', false);
});

it('opens savings vaults, accepts deposits, toggles account freeze, and enforces tenant isolation', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $account = BankAccount::factory()->for($user)->create(['balance' => 1_000_000]);
    $otherAccount = BankAccount::factory()->for($otherUser)->create(['balance' => 9_000_000]);
    $token = 'banksonic-account-token';

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('accounts.store'), [
            '_token' => $token,
            'account_name' => 'Tax Reserve',
            'account_type' => 'savings',
            'initial_deposit' => 250_000,
        ])->assertRedirect(route('accounts.index'));

    expect($user->bankAccounts()->count())->toBe(2);

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('accounts.deposit', $account), [
            '_token' => $token,
            'amount' => 500_000,
            'source_label' => 'ATM Cash In',
        ])->assertRedirect(route('accounts.index'));

    expect($account->fresh()->balance)->toBe(1_500_000);

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('accounts.toggle-status', $account), ['_token' => $token])
        ->assertRedirect(route('accounts.index'));

    expect($account->fresh()->status)->toBe(AccountStatus::Frozen);

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('accounts.deposit', $otherAccount), [
            '_token' => $token,
            'amount' => 100_000,
        ])->assertNotFound();
});

it('manages beneficiaries, resolves internal account lookups, and exports filtered CSV statements', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $siti = User::query()->where('email', 'siti@banksonic.test')->firstOrFail();
    $sitiRecipient = Recipient::factory()->for($siti)->create();
    $token = 'banksonic-recipient-token';

    $this->actingAs($raka)
        ->getJson(route('recipients.lookup', ['bank_code' => 'SONIC', 'account_number' => '8840 2048 7712']))
        ->assertOk()
        ->assertJson([
            'found' => true,
            'account_holder_name' => 'Siti Nurhaliza',
        ]);

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->post(route('recipients.store'), [
            '_token' => $token,
            'bank_code' => 'BNI',
            'account_number' => '0981234567',
            'account_holder_name' => 'Eko Prasetyo',
            'alias' => 'Eko',
            'is_favorite' => '1',
        ])->assertRedirect(route('recipients.index'));

    expect($raka->recipients()->where('account_number', '0981234567')->exists())->toBeTrue();

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->delete(route('recipients.destroy', $sitiRecipient), ['_token' => $token])
        ->assertNotFound();

    $this->actingAs($raka)
        ->get(route('transactions.export', ['direction' => 'credit']))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

it('generates remote pairing codes and revokes paired remote devices with tenant isolation', function (): void {
    $raka = User::factory()->create();
    $siti = User::factory()->create();
    $token = 'banksonic-remote-hub-token';

    $this->actingAs($raka)
        ->get(route('remote.index'))
        ->assertOk()
        ->assertSee('Connected Remote Controller')
        ->assertSee('bank-pairing-qr-svg', false)
        ->assertSee('banksonic-pair:', false);

    $pairing = $raka->remoteDevices()->whereNull('paired_at')->firstOrFail();
    expect(strlen((string) $pairing->pairing_code))->toBe(6);

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->post(route('remote.pairing-code'), ['_token' => $token])
        ->assertRedirect(route('remote.index'));

    $regenerated = $raka->remoteDevices()->whereNull('paired_at')->firstOrFail();
    expect(strlen((string) $regenerated->pairing_code))->toBe(6);

    $otherDevice = RemoteDevice::pairWithUser($siti)['device'];

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->delete(route('remote.destroy', $otherDevice), ['_token' => $token])
        ->assertNotFound();

    $this->actingAs($raka)
        ->withSession(['_token' => $token])
        ->delete(route('remote.destroy', $regenerated), ['_token' => $token])
        ->assertRedirect(route('remote.index'));

    expect(RemoteDevice::query()->find($regenerated->id))->toBeNull();
});
