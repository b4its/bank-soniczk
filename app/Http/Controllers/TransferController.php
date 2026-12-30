<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CancelTransferAction;
use App\Actions\ExecuteTransferAction;
use App\Actions\InitiateTransferAction;
use App\Enums\TransferType;
use App\Exceptions\TransferException;
use App\Http\Requests\Transfers\AuthorizeTransferRequest;
use App\Http\Requests\Transfers\InitiateTransferRequest;
use App\Models\Recipient;
use App\Models\Transfer;
use App\Models\User;
use App\Support\BankDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Coordinates the three-step Bank SONIC-ZK money transfer flow (compose, Obsidian PIN vault, receipt).
 */
final class TransferController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $transfers = $user->transfers()
            ->with('sourceAccount')
            ->paginate(12);

        return view('transfers.index', [
            'user' => $user,
            'transfers' => $transfers,
            'masked' => $user->privacy_shield,
        ]);
    }

    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $accounts = $user->bankAccounts()->get();
        $recipients = $user->recipients()->get();

        /** @var Recipient|null $prefillRecipient */
        $prefillRecipient = null;
        if ($request->filled('recipient')) {
            $prefillRecipient = $recipients->firstWhere('id', (int) $request->query('recipient'));
        }

        $defaultType = TransferType::Internal->value;
        if ($prefillRecipient !== null) {
            $defaultType = BankDirectory::isInternal($prefillRecipient->bank_code)
                ? TransferType::Internal->value
                : TransferType::External->value;
        }

        return view('transfers.create', [
            'user' => $user,
            'accounts' => $accounts,
            'recipients' => $recipients,
            'banks' => BankDirectory::all(),
            'prefillRecipient' => $prefillRecipient,
            'defaultType' => old('transfer_type', $defaultType),
            'masked' => $user->privacy_shield,
        ]);
    }

    public function store(InitiateTransferRequest $request, InitiateTransferAction $initiateTransfer): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        try {
            $transfer = $initiateTransfer->handle($user, [
                'source_account_id' => (int) $validated['source_account_id'],
                'transfer_type' => (string) $validated['transfer_type'],
                'own_destination_account_id' => isset($validated['own_destination_account_id']) ? (int) $validated['own_destination_account_id'] : null,
                'recipient_bank_code' => $validated['recipient_bank_code'] ?? null,
                'recipient_account_number' => $validated['recipient_account_number'] ?? null,
                'recipient_name' => $validated['recipient_name'] ?? null,
                'selected_recipient_id' => isset($validated['selected_recipient_id']) ? (int) $validated['selected_recipient_id'] : null,
                'amount' => (int) $validated['amount'],
                'note' => $validated['note'] ?? null,
                'save_recipient' => (bool) ($validated['save_recipient'] ?? false),
            ]);
        } catch (TransferException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('transfers.authorize.show', $transfer);
    }

    public function authorizeView(Request $request, Transfer $transfer): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($transfer->user_id === $user->id, 404);

        if (! $transfer->isPendingAuthorization()) {
            return redirect()->route('transfers.show', $transfer);
        }

        $transfer->load('sourceAccount');

        return view('transfers.authorize', [
            'user' => $user,
            'transfer' => $transfer,
            'remoteUrl' => rtrim((string) config('services.soniczk_remote.url'), '/'),
            'hasPairedRemote' => $user->remoteDevices()->whereNotNull('paired_at')->exists(),
        ]);
    }

    public function status(Request $request, Transfer $transfer): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($transfer->user_id === $user->id, 404);

        return response()->json([
            'status' => $transfer->status->value,
            'receipt_url' => route('transfers.show', $transfer),
        ]);
    }

    public function authorizeStore(
        AuthorizeTransferRequest $request,
        Transfer $transfer,
        ExecuteTransferAction $executeTransfer,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        abort_unless($transfer->user_id === $user->id, 404);

        try {
            $settled = $executeTransfer->handle($user, $transfer, (string) $request->validated()['pin']);
        } catch (TransferException $exception) {
            return back()->withErrors(['pin' => $exception->getMessage()]);
        }

        return redirect()
            ->route('transfers.show', $settled)
            ->with('status', 'Transfer authorized and settled.');
    }

    public function cancel(
        Request $request,
        Transfer $transfer,
        CancelTransferAction $cancelTransfer,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        abort_unless($transfer->user_id === $user->id, 404);

        try {
            $cancelTransfer->handle($user, $transfer);
        } catch (TransferException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('transfers.show', $transfer)
            ->with('status', 'Transfer cancelled. No funds were debited.');
    }

    public function show(Request $request, Transfer $transfer): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($transfer->user_id === $user->id, 404);

        $transfer->load(['sourceAccount', 'destinationAccount']);

        return view('transfers.show', [
            'user' => $user,
            'transfer' => $transfer,
            'masked' => $user->privacy_shield,
        ]);
    }
}
