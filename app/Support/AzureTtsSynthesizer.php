<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Synthesizes English accessibility TTS audio using Microsoft Azure Speech
 * voice en-US-Andrew:DragonHDLatestNeural when configured.
 */
final class AzureTtsSynthesizer
{
    public const string DEFAULT_VOICE = 'en-US-Andrew:DragonHDLatestNeural';

    public function isConfigured(): bool
    {
        return filled(config('services.azure_speech.key'));
    }

    public function voiceName(): string
    {
        $configured = (string) config('services.azure_speech.voice', self::DEFAULT_VOICE);

        return trim($configured) !== '' ? trim($configured) : self::DEFAULT_VOICE;
    }

    public function synthesize(string $rawText): ?string
    {
        $text = $this->normalizeText($rawText);
        $key = (string) config('services.azure_speech.key', '');

        if ($text === '' || trim($key) === '') {
            return null;
        }

        $region = trim((string) config('services.azure_speech.region', 'southeastasia')) ?: 'southeastasia';
        $voice = $this->voiceName();
        $cacheKey = 'azure_tts:'.sha1("{$region}|{$voice}|{$text}");

        /** @var string|null $cached */
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $ssml = '<speak version="1.0" xmlns="http://www.w3.org/2001/10/synthesis" xml:lang="en-US">'
            .'<voice name="'.htmlspecialchars($voice, ENT_XML1 | ENT_QUOTES, 'UTF-8').'">'
            .$escaped
            .'</voice>'
            .'</speak>';

        try {
            $response = Http::withHeaders([
                'Ocp-Apim-Subscription-Key' => trim($key),
                'Content-Type' => 'application/ssml+xml',
                'X-Microsoft-OutputFormat' => 'audio-24khz-48kbitrate-mono-mp3',
                'User-Agent' => 'SonicZkAccessibilityTTS/1.0',
            ])
                ->timeout(8)
                ->withBody($ssml, 'application/ssml+xml')
                ->post("https://{$region}.tts.speech.microsoft.com/cognitiveservices/v1");
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $audio = $response->body();
        if ($audio === '') {
            return null;
        }

        Cache::put($cacheKey, $audio, now()->addDays(7));

        return $audio;
    }

    public function normalizeText(string $text): string
    {
        $clean = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);

        return mb_substr($clean, 0, 380);
    }
}
