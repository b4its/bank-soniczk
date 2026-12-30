<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\CancelTransferAction;
use App\Actions\CreateBankAccountAction;
use App\Actions\ExecuteTransferAction;
use App\Actions\InitiateTransferAction;
use App\Enums\AccountType;
use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Exceptions\TransferException;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\LedgerTransaction;
use App\Models\Recipient;
use App\Models\RemoteDevice;
use App\Models\Transfer;
use App\Models\User;
use App\Models\WebauthnCredential;
use App\Support\AtmStateMachine;
use App\Support\BankDirectory;
use App\Support\MoneyFormatter;
use App\Support\WebAuthnVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Exposes authenticated remote-control, QR pairing, registration, and WebAuthn endpoints
 * connecting the soniczk companion app to Bank SONIC-ZK.
 */
final class RemoteBridgeController extends Controller
{
    public function pairWithCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pairing_code' => ['required', 'string', 'max:64'],
            'remote_code' => ['nullable', 'string', 'max:24'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $raw = trim((string) $validated['pairing_code']);
        if (str_starts_with(strtolower($raw), 'banksonic-pair:')) {
            $raw = substr($raw, strlen('banksonic-pair:'));
        }
        $code = strtoupper(trim($raw));

        if (strlen($code) !== 6) {
            return response()->json([
                'message' => 'Pairing code must be a valid 6-character code or Bank SONIC-ZK QR.',
            ], 422);
        }

        /** @var RemoteDevice|null $device */
        $device = RemoteDevice::query()
            ->with('user')
            ->where('pairing_code', $code)
            ->whereNull('paired_at')
            ->first();

        if ($device === null || ($device->expires_at !== null && $device->expires_at->isPast()) || $device->user === null) {
            return response()->json([
                'message' => 'Pairing QR or code is invalid or expired.',
            ], 422);
        }

        $remoteCode = $this->normalizeRemoteCode($validated['remote_code'] ?? null);
        $plainToken = $device->activatePairing(
            filled($validated['device_name'] ?? null)
                ? trim((string) $validated['device_name'])
                : 'SONIC-ZK Remote',
            $remoteCode,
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
            'remote_code' => ['nullable', 'string', 'max:24'],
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
            $this->normalizeRemoteCode($validated['remote_code'] ?? null),
        );

        return response()->json([
            'token' => $paired['plain_token'],
            'snapshot' => $this->buildSnapshot($user, $paired['device']),
        ]);
    }

    public function registerRemote(Request $request, CreateBankAccountAction $createBankAccount): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'pin' => ['required', 'digits:6'],
            'password' => ['nullable', 'string', 'min:8'],
            'remote_code' => ['nullable', 'string', 'max:24'],
            'device_name' => ['nullable', 'string', 'max:80'],
            'fingerprint_credential_id' => ['nullable', 'string', 'max:1024'],
            'fingerprint_public_key' => ['nullable', 'string', 'max:4096'],
            'fingerprint_device_label' => ['nullable', 'string', 'max:80'],
        ]);

        $fingerprintPem = null;
        $fingerprintCredId = filled($validated['fingerprint_credential_id'] ?? null)
            ? trim((string) $validated['fingerprint_credential_id'])
            : null;
        $fingerprintPubRaw = filled($validated['fingerprint_public_key'] ?? null)
            ? trim((string) $validated['fingerprint_public_key'])
            : null;

        if ($fingerprintCredId !== null && $fingerprintPubRaw !== null) {
            $fingerprintPem = WebAuthnVerifier::spkiBase64ToPem($fingerprintPubRaw);
            if ($fingerprintPem === null) {
                return response()->json([
                    'message' => 'Invalid fingerprint public key format.',
                ], 422);
            }
        }

        $remoteCode = $this->normalizeRemoteCode($validated['remote_code'] ?? null);
        $deviceName = filled($validated['device_name'] ?? null)
            ? trim((string) $validated['device_name'])
            : 'SONIC-ZK Remote';

        $result = DB::transaction(function () use (
            $validated,
            $createBankAccount,
            $fingerprintCredId,
            $fingerprintPem,
            $remoteCode,
            $deviceName,
        ): array {
            $customerCode = $this->generateUniqueCustomerCode();
            $email = filled($validated['email'] ?? null)
                ? strtolower(trim((string) $validated['email']))
                : strtolower($customerCode).'@remote.banksonic.test';

            $user = User::query()->create([
                'name' => trim((string) $validated['name']),
                'email' => $email,
                'customer_code' => $customerCode,
                'password' => filled($validated['password'] ?? null)
                    ? (string) $validated['password']
                    : Str::random(24),
                'transaction_pin' => (string) $validated['pin'],
                'privacy_shield' => false,
                'eyewear_volume' => 65,
                'clicker_enabled' => true,
                'clicker_volume' => 50,
                'spatial_direction' => 'center',
                'auth_method' => 'pin',
            ]);

            $createBankAccount->handle(
                user: $user,
                accountName: 'Primary Checking',
                type: AccountType::Checking,
                initialBalance: 5_000_000,
                isPrimary: true,
            );

            if ($fingerprintCredId !== null && $fingerprintPem !== null) {
                WebauthnCredential::query()->create([
                    'user_id' => $user->id,
                    'credential_id' => $fingerprintCredId,
                    'credential_id_hash' => hash('sha256', $fingerprintCredId),
                    'public_key_pem' => $fingerprintPem,
                    'device_label' => filled($validated['fingerprint_device_label'] ?? null)
                        ? trim((string) $validated['fingerprint_device_label'])
                        : 'Remote Device Fingerprint',
                ]);
            }

            $paired = RemoteDevice::pairWithUser($user, $deviceName, $remoteCode);

            return [
                'user' => $user,
                'device' => $paired['device'],
                'token' => $paired['plain_token'],
            ];
        });

        return response()->json([
            'token' => $result['token'],
            'snapshot' => $this->buildSnapshot($result['user'], $result['device']),
        ], 201);
    }

    public function biometricsChallenge(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['nullable', 'email'],
            'remote_code' => ['nullable', 'string', 'max:24'],
        ]);

        $challenge = WebAuthnVerifier::issueChallenge();
        $allowCredentials = [];

        if (filled($validated['email'] ?? null)) {
            $user = User::query()->where('email', $validated['email'])->first();
            if ($user !== null) {
                $allowCredentials = $user->webauthnCredentials()
                    ->pluck('credential_id')
                    ->map(static fn (string $id): array => ['type' => 'public-key', 'id' => $id])
                    ->values()
                    ->all();
            }
        } elseif (filled($validated['remote_code'] ?? null)) {
            $remoteCode = $this->normalizeRemoteCode($validated['remote_code']);
            $userIds = RemoteDevice::query()
                ->where('remote_code', $remoteCode)
                ->pluck('user_id')
                ->unique();

            if ($userIds->isNotEmpty()) {
                $allowCredentials = WebauthnCredential::query()
                    ->whereIn('user_id', $userIds)
                    ->pluck('credential_id')
                    ->map(static fn (string $id): array => ['type' => 'public-key', 'id' => $id])
                    ->values()
                    ->all();
            }
        }

        return response()->json([
            'challenge' => $challenge,
            'timeout' => 60000,
            'allow_credentials' => $allowCredentials,
        ]);
    }

    public function biometricsVerify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge' => ['required', 'string'],
            'credential_id' => ['required', 'string'],
            'client_data_json' => ['required', 'string'],
            'authenticator_data' => ['required', 'string'],
            'signature' => ['required', 'string'],
            'remote_code' => ['nullable', 'string', 'max:24'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $challenge = (string) $validated['challenge'];
        if (! WebAuthnVerifier::consumeChallenge($challenge)) {
            return response()->json([
                'message' => 'Fingerprint verification challenge expired or already used.',
            ], 422);
        }

        $credential = WebauthnCredential::findByCredentialId((string) $validated['credential_id']);
        if ($credential === null || $credential->user === null) {
            return response()->json([
                'message' => 'This device fingerprint is not registered with any Bank SONIC-ZK account.',
            ], 422);
        }

        $remoteBaseUrl = rtrim((string) config('services.soniczk_remote.url'), '/');
        $allowedOrigins = array_values(array_unique(array_filter([
            $remoteBaseUrl,
            'https://remote-soniczk.b4its.cloud',
            'http://localhost:19920',
            'http://127.0.0.1:19920',
        ])));

        $verified = WebAuthnVerifier::verifyAssertion(
            publicKeyPem: $credential->public_key_pem,
            expectedChallenge: $challenge,
            clientDataJsonB64Url: (string) $validated['client_data_json'],
            authenticatorDataB64Url: (string) $validated['authenticator_data'],
            signatureB64Url: (string) $validated['signature'],
            allowedOrigins: $allowedOrigins,
        );

        if (! $verified) {
            return response()->json([
                'message' => 'Fingerprint signature verification failed.',
            ], 422);
        }

        $credential->update([
            'sign_count' => $credential->sign_count + 1,
            'last_used_at' => now(),
        ]);

        $paired = RemoteDevice::pairWithUser(
            $credential->user,
            filled($validated['device_name'] ?? null)
                ? trim((string) $validated['device_name'])
                : 'SONIC-ZK Biometric Remote',
            $this->normalizeRemoteCode($validated['remote_code'] ?? null),
        );

        return response()->json([
            'token' => $paired['plain_token'],
            'snapshot' => $this->buildSnapshot($credential->user, $paired['device']),
        ]);
    }

    public function biometricsEnroll(Request $request): JsonResponse
    {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $device->user;

        $validated = $request->validate([
            'credential_id' => ['required', 'string', 'max:1024'],
            'public_key' => ['required', 'string', 'max:4096'],
            'device_label' => ['nullable', 'string', 'max:80'],
        ]);

        $pem = WebAuthnVerifier::spkiBase64ToPem((string) $validated['public_key']);
        if ($pem === null) {
            return response()->json([
                'message' => 'Invalid fingerprint public key format.',
            ], 422);
        }

        $credId = trim((string) $validated['credential_id']);
        WebauthnCredential::query()->updateOrCreate(
            ['credential_id_hash' => hash('sha256', $credId)],
            [
                'user_id' => $user->id,
                'credential_id' => $credId,
                'public_key_pem' => $pem,
                'device_label' => filled($validated['device_label'] ?? null)
                    ? trim((string) $validated['device_label'])
                    : 'Remote Device Fingerprint',
            ],
        );

        $device->update([
            'last_command' => 'fingerprint_enrolled',
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'enrolled' => true,
            'snapshot' => $this->buildSnapshot($user->fresh(), $device->fresh()),
        ]);
    }

    public function snapshot(Request $request, AtmStateMachine $atmMachine): JsonResponse
    {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $atmMachine->resolveProcessing($device->user);

        return response()->json([
            'snapshot' => $this->buildSnapshot($user, $device),
        ]);
    }

    public function command(Request $request, AtmStateMachine $atmMachine): JsonResponse
    {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $device->user;

        $validated = $request->validate([
            'command' => [
                'required',
                'string',
                Rule::in(['left', 'center', 'right', 'toggle_privacy_shield', 'update_preferences', 'reset_atm']),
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
        } elseif ($command === 'reset_atm') {
            $atmMachine->handleKey($user, 'reset');
        } elseif (in_array($command, ['left', 'center', 'right'], true)) {
            $atmResult = $atmMachine->handleKey($user, $command);
            if ($atmResult['error'] !== null) {
                $device->update([
                    'last_command' => $command,
                    'last_seen_at' => now(),
                ]);

                return response()->json([
                    'message' => $atmResult['error'],
                    'snapshot' => $this->buildSnapshot($atmResult['user'], $device->fresh()),
                ], 422);
            }
        }

        $device->update([
            'last_command' => $command,
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'snapshot' => $this->buildSnapshot($user->fresh(), $device->fresh()),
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

    public function issueWebHandoff(Request $request): JsonResponse
    {
        $device = $this->resolveDevice($request);
        /** @var User $user */
        $user = $device->user;

        $validated = $request->validate([
            'target' => ['nullable', 'string', 'in:dashboard,transfers,accounts,transactions,remote'],
        ]);

        $target = (string) ($validated['target'] ?? 'dashboard');
        $handoffToken = Str::random(48);

        Cache::put("bank:web-handoff:{$handoffToken}", [
            'user_id' => $user->id,
            'target' => $target,
        ], now()->addMinutes(2));

        $device->update([
            'last_command' => 'web_handoff',
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'handoff_token' => $handoffToken,
            'handoff_path' => route('remote.handoff', ['token' => $handoffToken], absolute: false),
            'target' => $target,
            'expires_in_seconds' => 120,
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

    private function normalizeRemoteCode(?string $raw): ?string
    {
        if (! filled($raw)) {
            return null;
        }

        return strtoupper(trim((string) $raw));
    }

    private function generateUniqueCustomerCode(): string
    {
        do {
            $candidate = 'SNK-'.random_int(10000, 99999);
        } while (User::query()->where('customer_code', $candidate)->exists());

        return $candidate;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshot(User $user, RemoteDevice $device): array
    {
        $atmMachine = app(AtmStateMachine::class);
        $user = $atmMachine->resolveProcessing($user);
        $masked = (bool) $user->privacy_shield;
        $accounts = $user->bankAccounts()->get();
        $accountIds = $accounts->pluck('id');
        $recipients = $user->recipients()->get();
        $fingerprintCount = $user->webauthnCredentials()->count();

        $pendingTransfers = $user->transfers()
            ->where('status', TransferStatus::PendingAuthorization)
            ->limit(5)
            ->get();

        $recentCompleted = $user->transfers()
            ->where('status', TransferStatus::Completed)
            ->limit(5)
            ->get();

        $recentLedger = $user->ledgerTransactions()
            ->whereIn('bank_account_id', $accountIds)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(6)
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
                'fingerprint_count' => $fingerprintCount,
                'total_balance' => $totalBalance,
                'formatted_total_balance' => MoneyFormatter::idr($totalBalance, $masked),
            ],
            'atm' => $atmMachine->present($user),
            'device' => [
                'id' => $device->id,
                'device_name' => $device->device_name,
                'remote_code' => $device->remote_code,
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
            'recent_ledger' => $recentLedger->map(
                fn (LedgerTransaction $tx): array => [
                    'id' => $tx->id,
                    'reference_code' => $tx->reference_code,
                    'category' => $tx->category->value,
                    'category_label' => $tx->category->label(),
                    'direction' => $tx->direction->value,
                    'counterparty_name' => $tx->counterparty_name,
                    'amount' => $tx->amount,
                    'formatted_amount' => MoneyFormatter::idr($tx->amount, $masked),
                    'formatted_signed_amount' => MoneyFormatter::signedIdr($tx->amount, $tx->direction->value, $masked),
                    'balance_after_formatted' => MoneyFormatter::idr($tx->balance_after, $masked),
                    'occurred_at_human' => $tx->occurred_at?->format('d M H:i') ?? '',
                ]
            )->values()->all(),
            'latest_nullifier' => $user->atm_last_nullifier ?: ($latestCompleted?->nullifier ?? '7B4C…92E1'),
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
