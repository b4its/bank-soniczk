<?php

declare(strict_types=1);

namespace App\Support;

use App\Actions\WithdrawFromAccountAction;
use App\Exceptions\TransferException;
use App\Models\User;

/**
 * Synchronized ATM screen state machine shared across Bank SONIC-ZK web dashboard and SONIC-ZK Remote.
 */
final class AtmStateMachine
{
    public const string SCREEN_MENU = 'menu';

    public const string SCREEN_WITHDRAW_AMOUNT = 'withdraw_amount';

    public const string SCREEN_WITHDRAW_CONFIRM = 'withdraw_confirm';

    public const string SCREEN_WITHDRAW_PROCESSING = 'withdraw_processing';

    public const string SCREEN_WITHDRAW_COMPLETE = 'withdraw_complete';

    public const string SCREEN_SETTINGS = 'settings';

    public const string SCREEN_TRANSFER = 'transfer';

    public function __construct(
        private readonly WithdrawFromAccountAction $withdrawAction,
    ) {}

    public function resolveProcessing(User $user): User
    {
        if (
            $user->atm_screen === self::SCREEN_WITHDRAW_PROCESSING
            && $user->atm_processing_until !== null
            && now()->gte($user->atm_processing_until)
        ) {
            $user->update([
                'atm_screen' => self::SCREEN_WITHDRAW_COMPLETE,
                'atm_processing_until' => null,
            ]);

            return $user->fresh() ?? $user;
        }

        return $user;
    }

    /**
     * Advance the ATM state machine for button 'left', 'center', 'right', or 'reset'.
     *
     * @return array{
     *     user: User,
     *     atm: array<string, mixed>,
     *     redirect_route: string|null,
     *     error: string|null
     * }
     */
    public function handleKey(User $user, string $button): array
    {
        $user = $this->resolveProcessing($user->fresh() ?? $user);
        $screen = (string) ($user->atm_screen ?: self::SCREEN_MENU);
        $redirectRoute = null;

        if ($button === 'reset') {
            $user->update([
                'atm_screen' => self::SCREEN_MENU,
                'atm_pending_amount' => null,
                'atm_processing_until' => null,
            ]);

            $fresh = $user->fresh() ?? $user;

            return [
                'user' => $fresh,
                'atm' => $this->present($fresh),
                'redirect_route' => null,
                'error' => null,
            ];
        }

        if ($screen === self::SCREEN_WITHDRAW_COMPLETE) {
            $user->update([
                'atm_screen' => self::SCREEN_MENU,
                'atm_pending_amount' => null,
                'atm_processing_until' => null,
            ]);

            $fresh = $user->fresh() ?? $user;

            return [
                'user' => $fresh,
                'atm' => $this->present($fresh),
                'redirect_route' => null,
                'error' => null,
            ];
        }

        if ($screen === self::SCREEN_WITHDRAW_PROCESSING) {
            return [
                'user' => $user,
                'atm' => $this->present($user),
                'redirect_route' => null,
                'error' => null,
            ];
        }

        if (in_array($screen, [self::SCREEN_SETTINGS, self::SCREEN_TRANSFER], true)) {
            $user->update([
                'atm_screen' => self::SCREEN_MENU,
                'atm_pending_amount' => null,
                'spatial_direction' => $button,
            ]);

            $fresh = $user->fresh() ?? $user;

            return [
                'user' => $fresh,
                'atm' => $this->present($fresh),
                'redirect_route' => null,
                'error' => null,
            ];
        }

        if ($screen === self::SCREEN_MENU) {
            if ($button === 'left') {
                $user->update([
                    'atm_screen' => self::SCREEN_SETTINGS,
                    'atm_pending_amount' => null,
                    'spatial_direction' => 'left',
                ]);
                $redirectRoute = 'security.edit';
            } elseif ($button === 'center') {
                $user->update([
                    'atm_screen' => self::SCREEN_WITHDRAW_AMOUNT,
                    'atm_pending_amount' => null,
                    'spatial_direction' => 'center',
                ]);
            } elseif ($button === 'right') {
                $user->update([
                    'atm_screen' => self::SCREEN_TRANSFER,
                    'atm_pending_amount' => null,
                    'spatial_direction' => 'right',
                ]);
                $redirectRoute = 'transfers.create';
            }
        } elseif ($screen === self::SCREEN_WITHDRAW_AMOUNT) {
            if ($button === 'left') {
                $user->update([
                    'atm_screen' => self::SCREEN_MENU,
                    'atm_pending_amount' => null,
                    'spatial_direction' => 'left',
                ]);
            } elseif ($button === 'center') {
                $user->update([
                    'atm_screen' => self::SCREEN_WITHDRAW_CONFIRM,
                    'atm_pending_amount' => 100_000,
                    'spatial_direction' => 'center',
                ]);
            } elseif ($button === 'right') {
                $user->update([
                    'atm_screen' => self::SCREEN_WITHDRAW_CONFIRM,
                    'atm_pending_amount' => 200_000,
                    'spatial_direction' => 'right',
                ]);
            }
        } elseif ($screen === self::SCREEN_WITHDRAW_CONFIRM) {
            if ($button === 'left') {
                // No -> return to first menu option
                $user->update([
                    'atm_screen' => self::SCREEN_MENU,
                    'atm_pending_amount' => null,
                    'spatial_direction' => 'left',
                ]);
            } elseif ($button === 'center') {
                // No -> return to previous step (amount selection)
                $user->update([
                    'atm_screen' => self::SCREEN_WITHDRAW_AMOUNT,
                    'atm_pending_amount' => null,
                    'spatial_direction' => 'center',
                ]);
            } elseif ($button === 'right') {
                $amount = (int) ($user->atm_pending_amount ?: 100_000);
                try {
                    $result = $this->withdrawAction->handle($user, $amount);
                } catch (TransferException $exception) {
                    $user->update([
                        'atm_screen' => self::SCREEN_WITHDRAW_AMOUNT,
                        'atm_pending_amount' => null,
                    ]);
                    $fresh = $user->fresh() ?? $user;

                    return [
                        'user' => $fresh,
                        'atm' => $this->present($fresh),
                        'redirect_route' => null,
                        'error' => $exception->getMessage(),
                    ];
                }

                $user->update([
                    'atm_screen' => self::SCREEN_WITHDRAW_PROCESSING,
                    'atm_processing_until' => now()->addSeconds(2),
                    'atm_last_amount' => $amount,
                    'atm_pending_amount' => null,
                    'atm_last_reference' => $result['transaction']->reference_code,
                    'atm_last_nullifier' => $result['nullifier'],
                    'spatial_direction' => 'right',
                ]);
            }
        }

        $fresh = $user->fresh() ?? $user;

        return [
            'user' => $fresh,
            'atm' => $this->present($fresh),
            'redirect_route' => $redirectRoute,
            'error' => null,
        ];
    }

    /**
     * Build normalized presentation metadata for both web ATM UI and soniczk remote sync.
     *
     * @return array<string, mixed>
     */
    public function present(User $user): array
    {
        $user = $this->resolveProcessing($user);
        $screen = (string) ($user->atm_screen ?: self::SCREEN_MENU);
        $masked = (bool) $user->privacy_shield;
        $totalBalance = (int) $user->bankAccounts()->sum('balance');
        $pendingAmount = (int) ($user->atm_pending_amount ?: 0);
        $lastAmount = (int) ($user->atm_last_amount ?: 0);

        $balanceFormatted = MoneyFormatter::idr($totalBalance, $masked);
        $pendingFormatted = $pendingAmount > 0 ? MoneyFormatter::idr($pendingAmount, false) : 'Rp 0';
        $lastFormatted = $lastAmount > 0 ? MoneyFormatter::idr($lastAmount, false) : 'Rp 0';

        $meta = match ($screen) {
            self::SCREEN_WITHDRAW_AMOUNT => [
                'title' => 'CASH WITHDRAWAL · SELECT AMOUNT',
                'prompt' => 'Please select your desired cash withdrawal amount:',
                'status_tag' => 'STEP 01 / AMOUNT',
                'buttons' => [
                    'left' => ['label' => 'Back', 'sub' => 'LEFT · MAIN MENU', 'hint' => '<-----------'],
                    'center' => ['label' => 'Rp 100.000', 'sub' => 'CENTER · 100K IDR', 'hint' => '• 100K IDR •'],
                    'right' => ['label' => 'Rp 200.000', 'sub' => 'RIGHT · 200K IDR', 'hint' => '----------->'],
                ],
            ],
            self::SCREEN_WITHDRAW_CONFIRM => [
                'title' => 'VERIFY CASH WITHDRAWAL',
                'prompt' => "Would you like to withdraw {$pendingFormatted} in cash?",
                'status_tag' => 'STEP 02 / VERIFY',
                'buttons' => [
                    'left' => ['label' => 'No (Main Menu)', 'sub' => 'LEFT · MAIN MENU', 'hint' => '<-----------'],
                    'center' => ['label' => 'No (Change Amount)', 'sub' => 'CENTER · PREVIOUS STEP', 'hint' => '• CANCEL •'],
                    'right' => ['label' => 'Yes, Withdraw Cash', 'sub' => 'RIGHT · CONFIRM', 'hint' => '----------->'],
                ],
            ],
            self::SCREEN_WITHDRAW_PROCESSING => [
                'title' => 'PROCESSING CASH WITHDRAWAL',
                'prompt' => 'Please wait, your cash is being processed',
                'status_tag' => 'STEP 03 / PROCESSING',
                'buttons' => [
                    'left' => ['label' => 'Processing...', 'sub' => 'PLEASE WAIT', 'hint' => '...'],
                    'center' => ['label' => 'Processing...', 'sub' => 'DISPENSING CASH', 'hint' => '...'],
                    'right' => ['label' => 'Processing...', 'sub' => 'PLEASE WAIT', 'hint' => '...'],
                ],
            ],
            self::SCREEN_WITHDRAW_COMPLETE => [
                'title' => 'TRANSACTION COMPLETE',
                'prompt' => "Cash withdrawal of {$lastFormatted} has been processed. Click any button to exit and return to the main menu.",
                'status_tag' => 'DONE · EXIT',
                'buttons' => [
                    'left' => ['label' => 'Exit to Menu', 'sub' => 'PRESS ANY BUTTON', 'hint' => '<-----------'],
                    'center' => ['label' => 'Exit to Menu', 'sub' => 'PRESS ANY BUTTON', 'hint' => '• EXIT •'],
                    'right' => ['label' => 'Exit to Menu', 'sub' => 'PRESS ANY BUTTON', 'hint' => '----------->'],
                ],
            ],
            self::SCREEN_SETTINGS => [
                'title' => 'ACCOUNT & SECURITY SETTINGS',
                'prompt' => 'You are viewing the Settings menu. Press any button to return to the ATM Main Menu.',
                'status_tag' => 'SETTINGS',
                'buttons' => [
                    'left' => ['label' => 'Back to Menu', 'sub' => 'PRESS ANY BUTTON', 'hint' => '<-----------'],
                    'center' => ['label' => 'Back to Menu', 'sub' => 'PRESS ANY BUTTON', 'hint' => '• MENU •'],
                    'right' => ['label' => 'Back to Menu', 'sub' => 'PRESS ANY BUTTON', 'hint' => '----------->'],
                ],
            ],
            self::SCREEN_TRANSFER => [
                'title' => 'FUND TRANSFER MENU',
                'prompt' => 'Transfer mode is active. Continue your transfer on the Transfer page or press any button to return to the ATM Main Menu.',
                'status_tag' => 'TRANSFER',
                'buttons' => [
                    'left' => ['label' => 'Back to Menu', 'sub' => 'PRESS ANY BUTTON', 'hint' => '<-----------'],
                    'center' => ['label' => 'Back to Menu', 'sub' => 'PRESS ANY BUTTON', 'hint' => '• MENU •'],
                    'right' => ['label' => 'Back to Menu', 'sub' => 'PRESS ANY BUTTON', 'hint' => '----------->'],
                ],
            ],
            default => [
                'title' => 'BANK SONIC-ZK ATM MAIN MENU',
                'prompt' => 'Please select a banking service using the LEFT, CENTER, or RIGHT button.',
                'status_tag' => 'MAIN MENU',
                'buttons' => [
                    'left' => ['label' => 'Back to Settings', 'sub' => 'LEFT · SETTINGS', 'hint' => '<-----------'],
                    'center' => ['label' => 'Cash Withdrawal', 'sub' => 'CENTER · WITHDRAW', 'hint' => '• WITHDRAW •'],
                    'right' => ['label' => 'Transfer', 'sub' => 'RIGHT · SEND FUNDS', 'hint' => '----------->'],
                ],
            ],
        };

        return [
            'screen' => $screen,
            'title' => $meta['title'],
            'prompt' => $meta['prompt'],
            'status_tag' => $meta['status_tag'],
            'balance' => $totalBalance,
            'balance_formatted' => $balanceFormatted,
            'pending_amount' => $pendingAmount,
            'pending_amount_formatted' => $pendingFormatted,
            'last_amount' => $lastAmount,
            'last_amount_formatted' => $lastFormatted,
            'last_reference' => $user->atm_last_reference,
            'last_nullifier' => $user->atm_last_nullifier,
            'buttons' => $meta['buttons'],
        ];
    }
}
