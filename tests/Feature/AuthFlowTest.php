<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\QrLoginToken;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

it('renders the portal, login with default QR camera scanner above email/password, and register pages', function (): void {
    $this->get(route('portal'))
        ->assertOk()
        ->assertSee('BANK SONIC-ZK')
        ->assertSee('Move money.');

    $loginResponse = $this->get(route('login'))
        ->assertOk()
        ->assertSee('Sign in to your')
        ->assertSee('Open Camera to Scan QR')
        ->assertSee('id="qr-camera-video"', false)
        ->assertSee('Sign In with Email &amp; Password', false)
        ->assertSee('data-secret-toggle="password"', false);

    $html = $loginResponse->getContent();
    expect(strpos($html, 'Open Camera to Scan QR'))
        ->toBeLessThan(strpos($html, 'Sign In with Email'));

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Open a Bank')
        ->assertSee('data-secret-toggle="password"', false)
        ->assertSee('data-secret-toggle="password_confirmation"', false)
        ->assertSee('data-secret-toggle="transaction_pin"', false)
        ->assertSee('data-secret-toggle="transaction_pin_confirmation"', false);
});

it('registers a new customer with a primary checking account and welcome balance', function (): void {
    $token = 'banksonic-auth-test-token';

    $this->withSession(['_token' => $token])
        ->post(route('register.store'), [
            '_token' => $token,
            'name' => 'Nadia Kusuma',
            'email' => 'nadia@banksonic.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'transaction_pin' => '654321',
            'transaction_pin_confirmation' => '654321',
        ])->assertRedirect();

    $this->assertAuthenticated();

    $user = User::query()->where('email', 'nadia@banksonic.test')->firstOrFail();

    expect($user->customer_code)->toStartWith('SNK-')
        ->and(Hash::check('654321', (string) $user->transaction_pin))->toBeTrue()
        ->and($user->bankAccounts()->count())->toBe(1)
        ->and($user->primaryAccount->balance)->toBe(5_000_000);
});

it('authenticates existing users, rejects invalid credentials, and supports demo login and logout', function (): void {
    $this->seed(DatabaseSeeder::class);
    $token = 'banksonic-auth-test-token';

    $this->withSession(['_token' => $token])
        ->post(route('login.store'), [
            '_token' => $token,
            'email' => 'raka@banksonic.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors(['email']);

    $this->assertGuest();

    $this->withSession(['_token' => $token])
        ->post(route('login.demo'), [
            '_token' => $token,
            'email' => 'raka@banksonic.test',
        ])->assertRedirect();

    $this->assertAuthenticated();

    $this->withSession(['_token' => $token])
        ->post(route('logout'), [
            '_token' => $token,
        ])->assertRedirect(route('portal'));

    $this->assertGuest();
});

it('signs in with a valid signed QR pass token and rejects invalid QR tokens', function (): void {
    $this->seed(DatabaseSeeder::class);
    $raka = User::query()->where('email', 'raka@banksonic.test')->firstOrFail();
    $token = 'banksonic-qr-test-token';

    $this->withSession(['_token' => $token])
        ->post(route('login.qr'), [
            '_token' => $token,
            'qr_token' => 'tampered-or-invalid-token',
        ])
        ->assertSessionHasErrors(['qr_token']);

    $this->assertGuest();

    $validQrPass = QrLoginToken::issue($raka);

    $this->withSession(['_token' => $token])
        ->post(route('login.qr'), [
            '_token' => $token,
            'qr_token' => $validQrPass,
        ])
        ->assertRedirect();

    $this->assertAuthenticatedAs($raka);
});
