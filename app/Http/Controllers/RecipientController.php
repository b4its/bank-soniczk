<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Banking\StoreRecipientRequest;
use App\Models\BankAccount;
use App\Models\Recipient;
use App\Models\User;
use App\Support\BankDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Manages saved transfer recipients and internal account number verification lookups.
 */
final class RecipientController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('banking.recipients', [
            'user' => $user,
            'recipients' => $user->recipients()->get(),
            'banks' => BankDirectory::all(),
        ]);
    }

    public function store(StoreRecipientRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $bankMeta = BankDirectory::find((string) $validated['bank_code']);
        $digits = preg_replace('/\D+/', '', (string) $validated['account_number']) ?? (string) $validated['account_number'];

        Recipient::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'bank_code' => $bankMeta['code'],
                'account_number' => $digits,
            ],
            [
                'bank_name' => $bankMeta['name'],
                'account_holder_name' => trim((string) $validated['account_holder_name']),
                'alias' => filled($validated['alias'] ?? null) ? trim((string) $validated['alias']) : null,
                'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
            ],
        );

        return redirect()
            ->route('recipients.index')
            ->with('status', 'Beneficiary saved to your transfer contacts.');
    }

    public function toggleFavorite(Request $request, Recipient $recipient): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($recipient->user_id === $user->id, 404);

        $recipient->update(['is_favorite' => ! $recipient->is_favorite]);

        return redirect()->route('recipients.index');
    }

    public function destroy(Request $request, Recipient $recipient): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($recipient->user_id === $user->id, 404);

        $recipient->delete();

        return redirect()
            ->route('recipients.index')
            ->with('status', 'Beneficiary removed.');
    }

    public function lookup(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $bankCode = strtoupper(trim((string) $request->query('bank_code', BankDirectory::INTERNAL_BANK_CODE)));
        $rawNumber = (string) $request->query('account_number', '');
        $digits = preg_replace('/\D+/', '', $rawNumber) ?? $rawNumber;

        if ($digits === '') {
            return response()->json([
                'found' => false,
                'message' => 'Enter an account number to verify.',
            ], 422);
        }

        if (BankDirectory::isInternal($bankCode)) {
            $account = BankAccount::query()
                ->with('user')
                ->where('account_number', $digits)
                ->first();

            if (! $account || ! $account->isActive()) {
                return response()->json([
                    'found' => false,
                    'message' => 'No active Bank SONIC-ZK account matches this number.',
                ]);
            }

            return response()->json([
                'found' => true,
                'bank_code' => 'SONIC',
                'bank_name' => 'Bank SONIC-ZK',
                'account_number' => $account->account_number,
                'account_holder_name' => $account->user?->name ?? 'SONIC-ZK Member',
            ]);
        }

        $saved = $user->recipients()
            ->where('bank_code', $bankCode)
            ->where('account_number', $digits)
            ->first();

        if ($saved) {
            return response()->json([
                'found' => true,
                'bank_code' => $saved->bank_code,
                'bank_name' => $saved->bank_name,
                'account_number' => $saved->account_number,
                'account_holder_name' => $saved->account_holder_name,
            ]);
        }

        return response()->json([
            'found' => false,
            'message' => 'External BI-FAST account — enter the recipient legal name manually.',
        ]);
    }
}
