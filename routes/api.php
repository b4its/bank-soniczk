<?php

declare(strict_types=1);

use App\Http\Controllers\Api\RemoteBridgeController;
use App\Http\Controllers\TtsController;
use Illuminate\Support\Facades\Route;

Route::post('/tts', [TtsController::class, 'synthesize']);

Route::prefix('remote')->group(function (): void {
    Route::post('/pair-code', [RemoteBridgeController::class, 'pairWithCode']);
    Route::post('/pair-credentials', [RemoteBridgeController::class, 'pairWithCredentials']);
    Route::post('/register', [RemoteBridgeController::class, 'registerRemote']);
    Route::post('/biometrics/challenge', [RemoteBridgeController::class, 'biometricsChallenge']);
    Route::post('/biometrics/verify', [RemoteBridgeController::class, 'biometricsVerify']);

    Route::middleware('remote.auth')->group(function (): void {
        Route::get('/snapshot', [RemoteBridgeController::class, 'snapshot']);
        Route::post('/command', [RemoteBridgeController::class, 'command']);
        Route::post('/biometrics/enroll', [RemoteBridgeController::class, 'biometricsEnroll']);
        Route::post('/transfers/initiate', [RemoteBridgeController::class, 'initiateTransfer']);
        Route::post('/transfers/{transfer}/authorize', [RemoteBridgeController::class, 'authorizeTransfer']);
        Route::post('/transfers/{transfer}/cancel', [RemoteBridgeController::class, 'cancelTransfer']);
        Route::post('/web-handoff', [RemoteBridgeController::class, 'issueWebHandoff']);
        Route::post('/disconnect', [RemoteBridgeController::class, 'disconnect']);
    });
});
