<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

it('synthesizes Indonesian TTS via Azure id-ID-Ardi:DragonHDLatestNeural when configured and caches repeated phrases', function (): void {
    config([
        'services.azure_speech.key' => 'test-azure-key',
        'services.azure_speech.region' => 'southeastasia',
        'services.azure_speech.voice' => 'id-ID-Ardi:DragonHDLatestNeural',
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
            'text' => 'Tombol tengah: Tarik Tunai',
        ])
        ->assertOk()
        ->assertHeader('Content-Type', 'audio/mpeg')
        ->assertHeader('X-TTS-Voice', 'id-ID-Ardi:DragonHDLatestNeural');

    expect($first->getContent())->toBe('FAKE-MP3-BYTES');

    Http::assertSent(static function ($request): bool {
        return str_contains($request->body(), 'id-ID-Ardi:DragonHDLatestNeural')
            && str_contains($request->body(), 'Tombol tengah: Tarik Tunai')
            && $request->header('Ocp-Apim-Subscription-Key') === ['test-azure-key'];
    });

    // Second request uses cache without another outbound Azure HTTP request.
    $this->withSession(['_token' => $token])
        ->post(route('tts.synthesize'), [
            '_token' => $token,
            'text' => 'Tombol tengah: Tarik Tunai',
        ])
        ->assertOk();

    Http::assertSentCount(1);
});

it('returns clean 200 OK free neural Indonesian TTS descriptor when Azure speech key is not configured', function (): void {
    config(['services.azure_speech.key' => '']);
    $token = 'tts-fallback-token';

    $this->withSession(['_token' => $token])
        ->postJson(route('tts.synthesize'), [
            '_token' => $token,
            'text' => 'Menu Utama',
        ])
        ->assertOk()
        ->assertJson([
            'fallback' => true,
            'mode' => 'free_neural_id',
            'reason' => 'using_free_neural_indonesian_tts',
            'lang' => 'id-ID',
        ]);
});
