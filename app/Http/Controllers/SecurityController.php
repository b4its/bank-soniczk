<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Security\UpdateDailyLimitRequest;
use App\Http\Requests\Security\UpdatePinRequest;
use App\Http\Requests\Security\UpdatePreferencesRequest;
use App\Models\BankAccount;
use App\Models\User;
use App\Support\MoneyFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Manages SONIC-ZK acoustic accessibility preferences, transaction PIN, and daily transfer limits.
 */
final class SecurityController extends Controller
{
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('banking.security', [
            'user' => $user,
            'accounts' => $user->bankAccounts()->get(),
        ]);
    }

    public function updatePreferences(UpdatePreferencesRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $user->update([
            'auth_method' => (string) $validated['auth_method'],
            'spatial_direction' => (string) $validated['spatial_direction'],
            'privacy_shield' => (bool) ($validated['privacy_shield'] ?? false),
            'eyewear_volume' => max(0, min(100, (int) $validated['eyewear_volume'])),
            'clicker_enabled' => (bool) ($validated['clicker_enabled'] ?? false),
            'clicker_volume' => max(0, min(100, (int) $validated['clicker_volume'])),
        ]);

        return redirect()
            ->route('security.edit')
            ->with('status', 'Accessibility & security preferences saved.');
    }

    public function updatePin(UpdatePinRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        if (! $user->hasPinConfigured() || ! Hash::check((string) $validated['current_pin'], (string) $user->transaction_pin)) {
            return back()->withErrors(['current_pin' => 'Current transaction PIN is incorrect.']);
        }

        $user->update([
            'transaction_pin' => (string) $validated['new_pin'],
        ]);

        return redirect()
            ->route('security.edit')
            ->with('status', '6-digit transaction PIN updated.');
    }

    public function updateDailyLimit(UpdateDailyLimitRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        /** @var BankAccount|null $account */
        $account = $user->bankAccounts()->find((int) $validated['bank_account_id']);
        abort_unless($account !== null, 404);

        $limit = (int) $validated['daily_limit'];
        $account->update(['daily_limit' => $limit]);

        return redirect()
            ->route('security.edit')
            ->with('status', "Daily transfer limit for {$account->account_name} set to ".MoneyFormatter::idr($limit).'.');
    }
}
