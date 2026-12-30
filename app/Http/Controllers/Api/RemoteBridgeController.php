<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\CancelTransferAction;
use App\Actions\ExecuteTransferAction;
use App\Actions\InitiateTransferAction;
use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Exceptions\TransferException;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Recipient;
use App\Models\RemoteDevice;
use App\Models\Transfer;
use App\Models\User;
use App\Support\BankDirectory;
use App\Support\MoneyFormatter;
use App\Support\QrLoginToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Exposes authenticated remote-control endpoints connecting the soniczk companion app to Bank SONIC-ZK.
 */
final class RemoteBridgeController extends Controller
{
    public function pairWithCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pairing_code' => ['required', 'string', 'size:6'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $code = strtoupper(trim((string) $validated['pairing_code']));

        /** @var RemoteDevice|null $device */
        $device = RemoteDevice::query()
            ->with('user')
            ->where('pairing_code', $code)
            ->whereNull('paired_at')
            ->first();

        if ($device === null || ($device->expires_at !== null && $device->expires_at->isPast()) || $device->user === null) {
            return response()->json([
                'message' => 'Pairing code is invalid or expired.',
            ], 422);
        }

        $plainToken = $device->activatePairing(
            filled($validated['device_name'] ?? null)
                ? trim((string) $validated['device_name'])
                : 'SONIC-ZK Remote',
        );

        return response()->json([
            'token' => $plainToken,
            'snapshot' => $this->buildSnapshot($device->user, $device->fresh()),
        ]);
    }

    public function pairWithCredentials(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if ($user === null || ! Hash::check((string) $validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid Bank SONIC-ZK credentials.',
            ], 422);
        }

        $paired = RemoteDevice::pairWithUser(
            $user,
            filled($validated['device_name'] ?? null)
                ? trim((string) $validated['device_name'])
                : 'SONIC-ZK Remote',
        );

        return response()->json([
            'token' => $paired['plain_token'],
            'snapshot' => $this->buildSnapshot($user, $paired['device']),
        ]);
    }

    public function snapshot(Request $request): JsonResponse
    {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $device->user;

        return response()->json([
            'snapshot' => $this->buildSnapshot($user, $device),
        ]);
    }

    public function command(Request $request): JsonResponse
    {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $device->user;

        $validated = $request->validate([
            'command' => [
                'required',
                'string',
                Rule::in(['left', 'center', 'right', 'toggle_privacy_shield', 'update_preferences']),
            ],
            'auth_method' => ['nullable', 'string', Rule::in(['pin', 'gesture', 'clicker', 'fingerprint'])],
            'spatial_direction' => ['nullable', 'string', Rule::in(['left', 'center', 'right'])],
            'eyewear_volume' => ['nullable', 'integer', 'min:0', 'max:100'],
            'clicker_enabled' => ['nullable', 'boolean'],
            'clicker_volume' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $command = (string) $validated['command'];

        if ($command === 'toggle_privacy_shield') {
            $user->update(['privacy_shield' => ! $user->privacy_shield]);
        } elseif ($command === 'update_preferences') {
            $mappedMethod = match ($validated['auth_method'] ?? $user->auth_method) {
                'fingerprint' => 'pin',
                default => (string) ($validated['auth_method'] ?? $user->auth_method),
            };
            $user->update([
                'auth_method' => $mappedMethod,
                'spatial_direction' => (string) ($validated['spatial_direction'] ?? $user->spatial_direction),
                'eyewear_volume' => (int) ($validated['eyewear_volume'] ?? $user->eyewear_volume),
                'clicker_enabled' => array_key_exists('clicker_enabled', $validated)
                    ? (bool) $validated['clicker_enabled']
                    : $user->clicker_enabled,
                'clicker_volume' => (int) ($validated['clicker_volume'] ?? $user->clicker_volume),
            ]);
        } elseif (in_array($command, ['left', 'center', 'right'], true)) {
            $user->update(['spatial_direction' => $command]);
        }

        $device->update([
            'last_command' => $command,
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'snapshot' => $this->buildSnapshot($user->fresh(), $device->fresh()),
        ]);
    }

    public function qrPass(Request $request): JsonResponse
    {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $device->user;

        $token = QrLoginToken::issue($user, 5);
        $device->update([
            'last_command' => 'qr_pass',
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'qr_token' => $token,
            'qr_payload' => "soniczk-qr:{$token}",
            'expires_in_seconds' => 300,
        ]);
    }

    public function initiateTransfer(Request $request, InitiateTransferAction $initiateTransfer): JsonResponse
    {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $device->user;

        $validated = $request->validate([
            'source_account_id' => ['nullable', 'integer'],
            'recipient_id' => ['nullable', 'integer'],
            'transfer_type' => ['nullable', 'string', Rule::in([TransferType::Internal->value, TransferType::External->value])],
            'recipient_bank_code' => ['nullable', 'string', Rule::in(BankDirectory::codes())],
            'recipient_account_number' => ['nullable', 'string', 'min:6', 'max:32'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:10000', 'max:250000000'],
            'note' => ['nullable', 'string', 'max:160'],
        ]);

        /** @var BankAccount|null $sourceAccount */
        $sourceAccount = isset($validated['source_account_id'])
            ? $user->bankAccounts()->find((int) $validated['source_account_id'])
            : ($user->primaryAccount ?? $user->bankAccounts()->first());

        if ($sourceAccount === null) {
            return response()->json([
                'message' => 'No source bank account found.',
            ], 422);
        }

        /** @var Recipient|null $savedRecipient */
        $savedRecipient = isset($validated['recipient_id'])
            ? $user->recipients()->find((int) $validated['recipient_id'])
            : null;

        if (isset($validated['recipient_id']) && $savedRecipient === null) {
            return response()->json([
                'message' => 'Selected beneficiary was not found.',
            ], 422);
        }

        $bankCode = $savedRecipient?->bank_code ?? (string) ($validated['recipient_bank_code'] ?? BankDirectory::INTERNAL_BANK_CODE);
        $accountNumber = $savedRecipient?->account_number ?? (string) ($validated['recipient_account_number'] ?? '');
        $holderName = $savedRecipient?->account_holder_name ?? ($validated['recipient_name'] ?? null);
        $transferType = BankDirectory::isInternal($bankCode)
            ? TransferType::Internal->value
            : TransferType::External->value;

        try {
            $transfer = $initiateTransfer->handle($user, [
                'source_account_id' => $sourceAccount->id,
                'transfer_type' => $transferType,
                'recipient_bank_code' => $bankCode,
                'recipient_account_number' => $accountNumber,
                'recipient_name' => $holderName,
                'selected_recipient_id' => $savedRecipient?->id,
                'amount' => (int) $validated['amount'],
                'note' => $validated['note'] ?? 'Initiated via SONIC-ZK Remote',
            ]);
        } catch (TransferException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        $device->update([
            'last_command' => 'initiate_transfer',
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'transfer' => $this->serializeTransfer($transfer, false),
            'snapshot' => $this->buildSnapshot($user->fresh(), $device->fresh()),
        ], 201);
    }

    public function authorizeTransfer(
        Request $request,
        Transfer $transfer,
        ExecuteTransferAction $executeTransfer,
    ): JsonResponse {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $device->user;

        if ($transfer->user_id !== $user->id) {
            return response()->json(['message' => 'Transfer not found.'], 404);
        }

        $validated = $request->validate([
            'pin' => ['required', 'digits:6'],
        ]);

        try {
            $settled = $executeTransfer->handle($user, $transfer, (string) $validated['pin']);
        } catch (TransferException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        $device->update([
            'last_command' => 'authorize_transfer',
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'transfer' => $this->serializeTransfer($settled, false),
            'snapshot' => $this->buildSnapshot($user->fresh(), $device->fresh()),
        ]);
    }

    public function cancelTransfer(
        Request $request,
        Transfer $transfer,
        CancelTransferAction $cancelTransfer,
    ): JsonResponse {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $device->user;

        if ($transfer->user_id !== $user->id) {
            return response()->json(['message' => 'Transfer not found.'], 404);
        }

        try {
            $cancelled = $cancelTransfer->handle($user, $transfer);
        } catch (TransferException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        $device->update([
            'last_command' => 'cancel_transfer',
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'transfer' => $this->serializeTransfer($cancelled, false),
            'snapshot' => $this->buildSnapshot($user->fresh(), $device->fresh()),
        ]);
    }

    public function disconnect(Request $request): JsonResponse
    {
        $device = $this->resolveDevice($request);
        $device->delete();

        return response()->json(['disconnected' => true]);
    }

    private function resolveDevice(Request $request): RemoteDevice
    {
        /** @var RemoteDevice $device */
        $device = $request->attributes->get('remote_device');

        return $device;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshot(User $user, RemoteDevice $device): array
    {
        $masked = (bool) $user->privacy_shield;
        $accounts = $user->bankAccounts()->get();
        $recipients = $user->recipients()->get();

        $pendingTransfers = $user->transfers()
            ->where('status', TransferStatus::PendingAuthorization)
            ->limit(5)
            ->get();

        $recentCompleted = $user->transfers()
            ->where('status', TransferStatus::Completed)
            ->limit(5)
            ->get();

        $latestCompleted = $recentCompleted->first();
        $totalBalance = (int) $accounts->sum('balance');

        return [
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'customer_code' => $user->customer_code,
                'privacy_shield' => $masked,
                'eyewear_volume' => $user->eyewear_volume,
                'clicker_enabled' => $user->clicker_enabled,
                'clicker_volume' => $user->clicker_volume,
                'spatial_direction' => $user->spatial_direction,
                'auth_method' => $user->auth_method,
                'total_balance' => $totalBalance,
                'formatted_total_balance' => MoneyFormatter::idr($totalBalance, $masked),
            ],
            'device' => [
                'id' => $device->id,
                'device_name' => $device->device_name,
                'last_command' => $device->last_command,
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
                'paired_at' => $device->paired_at?->toIso8601String(),
            ],
            'accounts' => $accounts->map(fn (BankAccount $account): array => [
                'id' => $account->id,
                'account_name' => $account->account_name,
                'account_number' => $account->account_number,
                'formatted_number' => MoneyFormatter::accountNumber($account->account_number, $masked),
                'balance' => $account->balance,
                'formatted_balance' => MoneyFormatter::idr($account->balance, $masked),
                'is_primary' => $account->is_primary,
                'status' => $account->status->value,
            ])->values()->all(),
            'recipients' => $recipients->map(fn (Recipient $recipient): array => [
                'id' => $recipient->id,
                'bank_code' => $recipient->bank_code,
                'bank_name' => $recipient->bank_name,
                'account_number' => $recipient->account_number,
                'formatted_number' => MoneyFormatter::accountNumber($recipient->account_number),
                'account_holder_name' => $recipient->account_holder_name,
                'alias' => $recipient->alias,
                'is_favorite' => $recipient->is_favorite,
            ])->values()->all(),
            'pending_transfers' => $pendingTransfers->map(
                fn (Transfer $transfer): array => $this->serializeTransfer($transfer, $masked)
            )->values()->all(),
            'recent_transfers' => $recentCompleted->map(
                fn (Transfer $transfer): array => $this->serializeTransfer($transfer, $masked)
            )->values()->all(),
            'latest_nullifier' => $latestCompleted?->nullifier ?? '7B4C…92E1',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTransfer(Transfer $transfer, bool $masked): array
    {
        return [
            'id' => $transfer->id,
            'reference_code' => $transfer->reference_code,
            'nullifier' => $transfer->nullifier,
            'status' => $transfer->status->value,
            'status_label' => $transfer->status->label(),
            'transfer_type' => $transfer->transfer_type->value,
            'recipient_bank_code' => $transfer->recipient_bank_code,
            'recipient_bank_name' => $transfer->recipient_bank_name,
            'recipient_account_number' => $transfer->recipient_account_number,
            'recipient_name' => $transfer->recipient_name,
            'amount' => $transfer->amount,
            'fee' => $transfer->fee,
            'total_debit' => $transfer->total_debit,
            'formatted_amount' => MoneyFormatter::idr($transfer->amount, $masked),
            'formatted_fee' => MoneyFormatter::idr($transfer->fee, $masked),
            'formatted_total_debit' => MoneyFormatter::idr($transfer->total_debit, $masked),
            'note' => $transfer->note,
            'authorized_at' => $transfer->authorized_at?->toIso8601String(),
        ];
    }
}
