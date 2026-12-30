<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

it('synthesizes English TTS via Azure en-US-Andrew:DragonHDLatestNeural when configured and caches repeated phrases', function (): void {
    config([
        'services.azure_speech.key' => 'test-azure-key',
        'services.azure_speech.region' => 'southeastasia',
        'services.azure_speech.voice' => 'en-US-Andrew:DragonHDLatestNeural',
    ]);
    Cache::flush();

    Http::fake([
        'https://southeastasia.tts.speech.microsoft.com/cognitiveservices/v1' => Http::response('FAKE-MP3-BYTES', 200, [
            'Content-Type' => 'audio/mpeg',
        ]),
    ]);

    $token = 'tts-csrf-token';

    $first = $this->withSession(['_token' => $token])
        ->post(route('tts.synthesize'), [
            '_token' => $token,
            'text' => 'Center button: Cash Withdrawal',
        ])
        ->assertOk()
        ->assertHeader('Content-Type', 'audio/mpeg')
        ->assertHeader('X-TTS-Voice', 'en-US-Andrew:DragonHDLatestNeural');

    expect($first->getContent())->toBe('FAKE-MP3-BYTES');

    Http::assertSent(static function ($request): bool {
        return str_contains($request->body(), 'en-US-Andrew:DragonHDLatestNeural')
            && str_contains($request->body(), 'Center button: Cash Withdrawal')
            && $request->header('Ocp-Apim-Subscription-Key') === ['test-azure-key'];
    });

    // Second request uses cache without another outbound Azure HTTP request.
    $this->withSession(['_token' => $token])
        ->post(route('tts.synthesize'), [
            '_token' => $token,
            'text' => 'Center button: Cash Withdrawal',
        ])
        ->assertOk();

    Http::assertSentCount(1);
});

it('returns clean 200 OK free neural English TTS descriptor when Azure speech key is not configured', function (): void {
    config(['services.azure_speech.key' => '']);
    $token = 'tts-fallback-token';

    $this->withSession(['_token' => $token])
        ->postJson(route('tts.synthesize'), [
            '_token' => $token,
            'text' => 'Main Menu',
        ])
        ->assertOk()
        ->assertJson([
            'fallback' => true,
            'mode' => 'free_neural_en',
            'reason' => 'using_free_neural_english_tts',
            'lang' => 'en-US',
        ]);
});
