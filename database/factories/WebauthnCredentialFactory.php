<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Models\WebauthnCredential;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebauthnCredential>
 */
class WebauthnCredentialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $credId = Str::random(32);

        return [
            'user_id' => User::factory(),
            'credential_id' => $credId,
            'credential_id_hash' => hash('sha256', $credId),
            'public_key_pem' => '',
            'device_label' => 'Device Fingerprint',
            'sign_count' => 0,
            'last_used_at' => null,
        ];
    }
}
