<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LedgerDirection;
use App\Enums\TransferStatus;
use App\Models\BankAccount;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Support\AtmStateMachine;
use App\Support\MoneyFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Displays the Bank SONIC-ZK synced ATM dashboard and handles interactive ATM screen actions.
 */
final class DashboardController extends Controller
{
    public function index(Request $request, AtmStateMachine $atmMachine): View
    {
        /** @var User $user */
        $user = $atmMachine->resolveProcessing($request->user());

        if (
            in_array($user->atm_screen, [AtmStateMachine::SCREEN_SETTINGS, AtmStateMachine::SCREEN_TRANSFER], true)
            && ! $request->boolean('preserve_atm')
        ) {
            $user = $atmMachine->handleKey($user, 'reset')['user'];
        }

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
            'atm' => $atmMachine->present($user),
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

    public function handleAtmAction(Request $request, AtmStateMachine $atmMachine): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:left,center,right,reset'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $result = $atmMachine->handleKey($user, (string) $validated['action']);

        if ($result['error'] !== null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $result['error'],
                    'atm' => $result['atm'],
                ], 422);
            }

            return back()->with('error', $result['error']);
        }

        if ($result['redirect_route'] !== null) {
            $redirectUrl = route($result['redirect_route']);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'atm' => $result['atm'],
                    'redirect_url' => $redirectUrl,
                ]);
            }

            return redirect()->to($redirectUrl);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'atm' => $result['atm'],
                'accounts' => $this->serializeAccounts($result['user']),
                'recent_transactions' => $this->serializeRecentLedger($result['user']),
            ]);
        }

        return redirect()->route('dashboard');
    }

    public function atmState(Request $request, AtmStateMachine $atmMachine): JsonResponse
    {
        /** @var User $user */
        $user = $atmMachine->resolveProcessing($request->user());

        return response()->json([
            'ok' => true,
            'masked' => (bool) $user->privacy_shield,
            'atm' => $atmMachine->present($user),
            'accounts' => $this->serializeAccounts($user),
            'recent_transactions' => $this->serializeRecentLedger($user),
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

    /**
     * @return list<array<string, mixed>>
     */
    private function serializeAccounts(User $user): array
    {
        $masked = (bool) $user->privacy_shield;

        return $user->bankAccounts()->get()->map(fn (BankAccount $account): array => [
            'id' => $account->id,
            'account_name' => $account->account_name,
            'formatted_number' => MoneyFormatter::accountNumber($account->account_number, $masked),
            'formatted_balance' => MoneyFormatter::idr($account->balance, $masked),
            'is_primary' => $account->is_primary,
        ])->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function serializeRecentLedger(User $user): array
    {
        $masked = (bool) $user->privacy_shield;
        $accountIds = $user->bankAccounts()->pluck('id');

        return $user->ledgerTransactions()
            ->whereIn('bank_account_id', $accountIds)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (LedgerTransaction $tx): array => [
                'id' => $tx->id,
                'counterparty_name' => $tx->counterparty_name,
                'reference_code' => $tx->reference_code,
                'category_label' => $tx->category->label(),
                'direction' => $tx->direction->value,
                'occurred_at_human' => $tx->occurred_at?->format('d M H:i') ?? '',
                'formatted_signed_amount' => MoneyFormatter::signedIdr($tx->amount, $tx->direction->value, $masked),
                'balance_after_formatted' => MoneyFormatter::idr($tx->balance_after, $masked),
            ])->values()->all();
    }
}
