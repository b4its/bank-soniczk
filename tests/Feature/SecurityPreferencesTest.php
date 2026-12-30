<?php

declare(strict_types=1);

use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('renders and persists acoustic accessibility and privacy shield preferences', function (): void {
    $user = User::factory()->create();
    BankAccount::factory()->for($user)->create();
    $token = 'banksonic-sec-token';

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertOk()
        ->assertSee('Accessibility')
        ->assertSee('Bone-Conduction Eyewear Volume')
        ->assertSee('Pocket Clicker Sync')
        ->assertSee('data-eye-state="open"', false);

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('security.preferences.update'), [
            '_token' => $token,
            'auth_method' => 'clicker',
            'spatial_direction' => 'left',
            'privacy_shield' => '1',
            'eyewear_volume' => 35,
            'clicker_enabled' => '0',
            'clicker_volume' => 20,
        ])
        ->assertRedirect(route('security.edit'));

    $fresh = $user->fresh();
    expect($fresh->auth_method)->toBe('clicker')
        ->and($fresh->spatial_direction)->toBe('left')
        ->and($fresh->privacy_shield)->toBeTrue()
        ->and($fresh->eyewear_volume)->toBe(35)
        ->and($fresh->clicker_enabled)->toBeFalse()
        ->and($fresh->clicker_volume)->toBe(20);

    $this->actingAs($fresh)
        ->get(route('security.edit'))
        ->assertOk()
        ->assertSee('data-eye-state="closed"', false);

    $this->actingAs($fresh)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-eyewear-volume="35"', false)
        ->assertSee('data-clicker-enabled="0"', false);
});

it('rotates transaction PIN and updates daily transfer limits securely', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $account = BankAccount::factory()->for($user)->create(['daily_limit' => 50_000_000]);
    $otherAccount = BankAccount::factory()->for($otherUser)->create();
    $token = 'banksonic-pin-token';

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('security.pin.update'), [
            '_token' => $token,
            'current_pin' => '000000',
            'new_pin' => '654321',
            'new_pin_confirmation' => '654321',
        ])
        ->assertSessionHasErrors(['current_pin']);

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('security.pin.update'), [
            '_token' => $token,
            'current_pin' => '123456',
            'new_pin' => '654321',
            'new_pin_confirmation' => '654321',
        ])
        ->assertRedirect(route('security.edit'));

    expect(Hash::check('654321', (string) $user->fresh()->transaction_pin))->toBeTrue();

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('security.limits.update'), [
            '_token' => $token,
            'bank_account_id' => $account->id,
            'daily_limit' => 15_000_000,
        ])
        ->assertRedirect(route('security.edit'));

    expect($account->fresh()->daily_limit)->toBe(15_000_000);

    $this->actingAs($user)
        ->withSession(['_token' => $token])
        ->post(route('security.limits.update'), [
            '_token' => $token,
            'bank_account_id' => $otherAccount->id,
            'daily_limit' => 10_000_000,
        ])
        ->assertNotFound();
});
