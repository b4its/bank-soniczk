<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\RemoteDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateRemoteDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = (string) ($request->bearerToken() ?? '');
        $device = RemoteDevice::findByBearerToken($bearer);

        if ($device === null || $device->user === null) {
            return response()->json([
                'message' => 'Unauthenticated remote device token.',
            ], 401);
        }

        $device->forceFill(['last_seen_at' => now()])->saveQuietly();
        $request->attributes->set('remote_device', $device);

        return $next($request);
    }
}
