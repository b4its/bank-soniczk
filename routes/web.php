<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RecipientController;
use App\Http\Controllers\RemoteController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\TtsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'portal'])->name('portal');
Route::post('/tts', [TtsController::class, 'synthesize'])->name('tts.synthesize');
Route::get('/remote/handoff/{token}', [RemoteController::class, 'consumeWebHandoff'])->name('remote.handoff');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::post('/demo-login', [AuthController::class, 'demoLogin'])->name('login.demo');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/atm/action', [DashboardController::class, 'handleAtmAction'])->name('atm.action');
    Route::get('/atm/state', [DashboardController::class, 'atmState'])->name('atm.state');
    Route::post('/privacy-shield/toggle', [DashboardController::class, 'togglePrivacyShield'])->name('privacy-shield.toggle');

    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::post('/accounts/{account}/deposit', [AccountController::class, 'deposit'])->name('accounts.deposit');
    Route::post('/accounts/{account}/toggle-status', [AccountController::class, 'toggleStatus'])->name('accounts.toggle-status');

    Route::get('/recipients', [RecipientController::class, 'index'])->name('recipients.index');
    Route::post('/recipients', [RecipientController::class, 'store'])->name('recipients.store');
    Route::post('/recipients/{recipient}/favorite', [RecipientController::class, 'toggleFavorite'])->name('recipients.favorite');
    Route::delete('/recipients/{recipient}', [RecipientController::class, 'destroy'])->name('recipients.destroy');
    Route::get('/recipients/lookup', [RecipientController::class, 'lookup'])->name('recipients.lookup');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');

    Route::get('/transfers', [TransferController::class, 'index'])->name('transfers.index');
    Route::get('/transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::get('/transfers/{transfer}/authorize', [TransferController::class, 'authorizeView'])->name('transfers.authorize.show');
    Route::post('/transfers/{transfer}/authorize', [TransferController::class, 'authorizeStore'])->name('transfers.authorize.store');
    Route::get('/transfers/{transfer}/status', [TransferController::class, 'status'])->name('transfers.status');
    Route::post('/transfers/{transfer}/cancel', [TransferController::class, 'cancel'])->name('transfers.cancel');
    Route::get('/transfers/{transfer}', [TransferController::class, 'show'])->name('transfers.show');

    Route::get('/remote', [RemoteController::class, 'index'])->name('remote.index');
    Route::get('/remote/launch', [RemoteController::class, 'launchRemote'])->name('remote.launch');
    Route::post('/remote/pairing-code', [RemoteController::class, 'generatePairingCode'])->name('remote.pairing-code');
    Route::delete('/remote/{remoteDevice}', [RemoteController::class, 'destroy'])->name('remote.destroy');

    Route::get('/security', [SecurityController::class, 'edit'])->name('security.edit');
    Route::post('/security/preferences', [SecurityController::class, 'updatePreferences'])->name('security.preferences.update');
    Route::post('/security/pin', [SecurityController::class, 'updatePin'])->name('security.pin.update');
    Route::post('/security/limits', [SecurityController::class, 'updateDailyLimit'])->name('security.limits.update');
});
