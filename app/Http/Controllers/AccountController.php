<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateBankAccountAction;
use App\Actions\DepositToAccountAction;
use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Exceptions\TransferException;
use App\Http\Requests\Banking\DepositAccountRequest;
use App\Http\Requests\Banking\StoreAccountRequest;
use App\Models\BankAccount;
use App\Models\User;
use App\Support\MoneyFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Manages user bank accounts, savings vault creation, top-up deposits, and freeze controls.
 */
final class AccountController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $accounts = $user->bankAccounts()->get();

        return view('banking.accounts', [
            'user' => $user,
            'accounts' => $accounts,
            'masked' => $user->privacy_shield,
        ]);
    }

    public function store(StoreAccountRequest $request, CreateBankAccountAction $createBankAccount): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $account = $createBankAccount->handle(
            user: $user,
            accountName: (string) $validated['account_name'],
            type: AccountType::from((string) $validated['account_type']),
            initialBalance: (int) ($validated['initial_deposit'] ?? 0),
            isPrimary: $user->bankAccounts()->doesntExist(),
        );

        return redirect()
            ->route('accounts.index')
            ->with('status', "Opened {$account->account_name} (".MoneyFormatter::accountNumber($account->account_number).').');
    }

    public function deposit(
        DepositAccountRequest $request,
        BankAccount $account,
        DepositToAccountAction $depositAction,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        abort_unless($account->user_id === $user->id, 404);

        $validated = $request->validated();

        try {
            $depositAction->handle(
                user: $user,
                account: $account,
                amount: (int) $validated['amount'],
                sourceLabel: filled($validated['source_label'] ?? null)
                    ? (string) $validated['source_label']
                    : 'Instant Top-Up Deposit',
            );
        } catch (TransferException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('accounts.index')
            ->with('status', 'Credited '.MoneyFormatter::idr((int) $validated['amount'])." into {$account->account_name}.");
    }

    public function toggleStatus(Request $request, BankAccount $account): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($account->user_id === $user->id, 404);

        $nextStatus = $account->isActive() ? AccountStatus::Frozen : AccountStatus::Active;
        $account->update(['status' => $nextStatus]);

        return redirect()
            ->route('accounts.index')
            ->with('status', "{$account->account_name} is now {$nextStatus->label()}.");
    }
}
