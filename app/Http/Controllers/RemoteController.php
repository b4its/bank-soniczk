<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RemoteDevice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Manages pairing codes and connected SONIC-ZK Remote devices for the authenticated customer.
 */
final class RemoteController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $devices = $user->remoteDevices()
            ->whereNotNull('paired_at')
            ->get();

        $activePairing = $user->remoteDevices()
            ->whereNull('paired_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($activePairing === null) {
            $activePairing = RemoteDevice::issuePairingCode($user);
        }

        return view('banking.remote', [
            'user' => $user,
            'devices' => $devices,
            'activePairing' => $activePairing,
            'qrPayload' => "banksonic-pair:{$activePairing->pairing_code}",
            'remoteUrl' => rtrim((string) config('services.soniczk_remote.url'), '/'),
        ]);
    }

    public function generatePairingCode(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->remoteDevices()
            ->whereNull('paired_at')
            ->delete();

        $device = RemoteDevice::issuePairingCode($user);

        return redirect()
            ->route('remote.index')
            ->with('status', "Pairing code {$device->pairing_code} generated (valid for 15 minutes).");
    }

    public function destroy(Request $request, RemoteDevice $remoteDevice): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($remoteDevice->user_id === $user->id, 404);

        $remoteDevice->delete();

        return redirect()
            ->route('remote.index')
            ->with('status', 'Remote device disconnected and token revoked.');
    }
}
