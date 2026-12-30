<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateBankAccountAction;
use App\Enums\AccountType;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\QrLoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\QrLoginToken;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

/**
 * Handles Bank SONIC-ZK portal entry, sign-in, demo switching, registration, and logout.
 */
final class AuthController extends Controller
{
    public function portal(): View|RedirectResponse
    {
        if (Auth::check() && Route::has('dashboard')) {
            return redirect()->route('dashboard');
        }

        return view('welcome');
    }

    public function showLogin(): View
    {
        $demoQrToken = null;
        if (app()->isLocal()) {
            $demoUser = User::query()->where('email', 'raka@banksonic.test')->first();
            if ($demoUser !== null) {
                $demoQrToken = QrLoginToken::issue($demoUser);
            }
        }

        return view('auth.login', [
            'demoQrToken' => $demoQrToken,
        ]);
    }

    public function qrLogin(QrLoginRequest $request): RedirectResponse
    {
        $user = QrLoginToken::verify((string) $request->validated()['qr_token']);

        if ($user === null) {
            return back()->withErrors([
                'qr_token' => 'Invalid or expired SONIC-ZK QR pass.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->intended(Route::has('dashboard') ? route('dashboard') : route('portal'))
            ->with('status', "Verified via QR camera pass as {$user->name} ({$user->customer_code}).");
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(Route::has('dashboard') ? route('dashboard') : route('portal'));
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', Rule::in(['raka@banksonic.test', 'siti@banksonic.test'])],
        ]);

        $demoUser = User::query()->where('email', $validated['email'])->first();

        if (! $demoUser && app()->isLocal()) {
            app(DatabaseSeeder::class)->run();
            $demoUser = User::query()->where('email', $validated['email'])->first();
        }

        if (! $demoUser) {
            return back()->with('error', 'Demo accounts are not seeded. Run database seeder first.');
        }

        Auth::login($demoUser);
        $request->session()->regenerate();

        return redirect()->route(Route::has('dashboard') ? 'dashboard' : 'portal')
            ->with('status', "Signed in as {$demoUser->name} ({$demoUser->customer_code}).");
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request, CreateBankAccountAction $createBankAccount): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $createBankAccount): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'customer_code' => $this->generateUniqueCustomerCode(),
                'password' => $validated['password'],
                'transaction_pin' => $validated['transaction_pin'],
                'privacy_shield' => false,
                'eyewear_volume' => 65,
                'clicker_enabled' => true,
                'clicker_volume' => 50,
                'spatial_direction' => 'center',
                'auth_method' => 'pin',
            ]);

            $createBankAccount->handle(
                user: $user,
                accountName: 'Primary Checking',
                type: AccountType::Checking,
                initialBalance: 5_000_000,
                isPrimary: true,
            );

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route(Route::has('dashboard') ? 'dashboard' : 'portal')
            ->with('status', 'Account opened with Rp 5.000.000 welcome balance.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal')->with('status', 'Session locked and signed out.');
    }

    private function generateUniqueCustomerCode(): string
    {
        do {
            $candidate = 'SNK-'.random_int(10000, 99999);
        } while (User::query()->where('customer_code', $candidate)->exists());

        return $candidate;
    }
}
