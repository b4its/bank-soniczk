<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RemoteDevice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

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

    public function launchRemote(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $device = RemoteDevice::issuePairingCode($user, 'Bank Seamless Handoff');
        $remoteUrl = rtrim((string) config('services.soniczk_remote.url'), '/');

        return redirect()->away("{$remoteUrl}/?pair={$device->pairing_code}");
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

    public function consumeWebHandoff(Request $request, string $token): RedirectResponse
    {
        $payload = Cache::pull("bank:web-handoff:{$token}");
        $user = is_array($payload) && isset($payload['user_id'])
            ? User::query()->find((int) $payload['user_id'])
            : null;

        if ($user === null) {
            return redirect()
                ->route('login')
                ->with('error', 'Remote bank handoff expired or already used. Please open Bank SONIC-ZK again from your remote.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $routeName = match ((string) ($payload['target'] ?? 'dashboard')) {
            'transfers' => 'transfers.create',
            'accounts' => 'accounts.index',
            'transactions' => 'transactions.index',
            'remote' => 'remote.index',
            default => 'dashboard',
        };

        return redirect()->route($routeName);
    }
}
