<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LedgerDirection;
use App\Enums\TransferStatus;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Displays the Bank SONIC-ZK customer overview dashboard and toggles privacy shield masking.
 */
final class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $accounts = $user->bankAccounts()->get();
        $totalBalance = $accounts->sum('balance');
        $accountIds = $accounts->pluck('id');

        $thirtyDaysAgo = now()->subDays(30);

        $monthlyCredits = (int) $user->ledgerTransactions()
            ->where('direction', LedgerDirection::Credit)
            ->where('occurred_at', '>=', $thirtyDaysAgo)
            ->sum('amount');

        $monthlyDebits = (int) $user->ledgerTransactions()
            ->where('direction', LedgerDirection::Debit)
            ->where('occurred_at', '>=', $thirtyDaysAgo)
            ->sum('amount');

        $recentTransactions = $user->ledgerTransactions()
            ->with('bankAccount')
            ->whereIn('bank_account_id', $accountIds)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $favoriteRecipients = $user->recipients()
            ->where('is_favorite', true)
            ->limit(6)
            ->get();

        $pendingTransfers = $user->transfers()
            ->where('status', TransferStatus::PendingAuthorization)
            ->limit(3)
            ->get();

        return view('banking.dashboard', [
            'user' => $user,
            'accounts' => $accounts,
            'totalBalance' => $totalBalance,
            'monthlyCredits' => $monthlyCredits,
            'monthlyDebits' => $monthlyDebits,
            'recentTransactions' => $recentTransactions,
            'favoriteRecipients' => $favoriteRecipients,
            'pendingTransfers' => $pendingTransfers,
            'masked' => $user->privacy_shield,
        ]);
    }

    public function togglePrivacyShield(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->update(['privacy_shield' => ! $user->privacy_shield]);

        return back()->with(
            'status',
            $user->privacy_shield ? 'Privacy Shield enabled — balances masked.' : 'Privacy Shield disabled — balances visible.',
        );
    }
}
