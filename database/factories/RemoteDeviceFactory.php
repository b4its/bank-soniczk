<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\RemoteDevice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RemoteDevice>
 */
class RemoteDeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'device_name' => 'SONIC-ZK Remote',
            'pairing_code' => 'SNK742',
            'api_token_hash' => null,
            'last_command' => null,
            'last_seen_at' => null,
            'paired_at' => null,
            'expires_at' => now()->addMinutes(15),
        ];
    }
}
