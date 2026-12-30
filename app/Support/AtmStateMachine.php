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
                // Tidak -> kembali ke opsi menu pertama
                $user->update([
                    'atm_screen' => self::SCREEN_MENU,
                    'atm_pending_amount' => null,
                    'spatial_direction' => 'left',
                ]);
            } elseif ($button === 'center') {
                // Tidak -> kembali ke sesi sebelumnya (pilih nominal)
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
                'title' => 'TARIK TUNAI · MASUKKAN NOMINAL',
                'prompt' => 'Pilih nominal penarikan tunai yang Anda inginkan:',
                'status_tag' => 'STEP 01 / NOMINAL',
                'buttons' => [
                    'left' => ['label' => 'Kembali', 'sub' => 'KIRI · MENU UTAMA', 'hint' => '<-----------'],
                    'center' => ['label' => 'Rp 100.000', 'sub' => 'TENGAH · 100 RIBU', 'hint' => '• 100 RIBU •'],
                    'right' => ['label' => 'Rp 200.000', 'sub' => 'KANAN · 200 RIBU', 'hint' => '----------->'],
                ],
            ],
            self::SCREEN_WITHDRAW_CONFIRM => [
                'title' => 'VERIFIKASI TARIK TUNAI',
                'prompt' => "Apakah Anda ingin menarik tunai sebesar {$pendingFormatted}?",
                'status_tag' => 'STEP 02 / VERIFIKASI',
                'buttons' => [
                    'left' => ['label' => 'Tidak (Menu Utama)', 'sub' => 'KIRI · MENU PERTAMA', 'hint' => '<-----------'],
                    'center' => ['label' => 'Tidak (Ubah Nominal)', 'sub' => 'TENGAH · SESI SEBELUMNYA', 'hint' => '• BATAL •'],
                    'right' => ['label' => 'Iya, Tarik Tunai', 'sub' => 'KANAN · SETUJUI', 'hint' => '----------->'],
                ],
            ],
            self::SCREEN_WITHDRAW_PROCESSING => [
                'title' => 'MEMPROSES PENARIKAN TUNAI',
                'prompt' => 'Mohon menunggu, uang anda sedang kami proses',
                'status_tag' => 'STEP 03 / PROSES',
                'buttons' => [
                    'left' => ['label' => 'Memproses...', 'sub' => 'MOHON TUNGGU', 'hint' => '...'],
                    'center' => ['label' => 'Memproses...', 'sub' => 'UANG SEDANG DIPROSES', 'hint' => '...'],
                    'right' => ['label' => 'Memproses...', 'sub' => 'MOHON TUNGGU', 'hint' => '...'],
                ],
            ],
            self::SCREEN_WITHDRAW_COMPLETE => [
                'title' => 'TRANSAKSI ANDA SELESAI',
                'prompt' => "Penarikan tunai sebesar {$lastFormatted} berhasil diproses. Klik tombol mana saja untuk keluar dan kembali ke menu utama.",
                'status_tag' => 'SELESAI · KELUAR',
                'buttons' => [
                    'left' => ['label' => 'Keluar ke Menu', 'sub' => 'KLIK TOMBOL MANA SAJA', 'hint' => '<-----------'],
                    'center' => ['label' => 'Keluar ke Menu', 'sub' => 'KLIK TOMBOL MANA SAJA', 'hint' => '• KELUAR •'],
                    'right' => ['label' => 'Keluar ke Menu', 'sub' => 'KLIK TOMBOL MANA SAJA', 'hint' => '----------->'],
                ],
            ],
            self::SCREEN_SETTINGS => [
                'title' => 'PENGATURAN AKUN & KEAMANAN',
                'prompt' => 'Anda sedang membuka menu Pengaturan. Tekan tombol mana saja untuk kembali ke Menu Utama ATM.',
                'status_tag' => 'PENGATURAN',
                'buttons' => [
                    'left' => ['label' => 'Kembali ke Menu', 'sub' => 'KLIK TOMBOL MANA SAJA', 'hint' => '<-----------'],
                    'center' => ['label' => 'Kembali ke Menu', 'sub' => 'KLIK TOMBOL MANA SAJA', 'hint' => '• MENU •'],
                    'right' => ['label' => 'Kembali ke Menu', 'sub' => 'KLIK TOMBOL MANA SAJA', 'hint' => '----------->'],
                ],
            ],
            self::SCREEN_TRANSFER => [
                'title' => 'MENU TRANSFER DANA',
                'prompt' => 'Mode Transfer aktif. Lanjutkan transfer dari halaman Transfer atau tekan tombol mana saja untuk kembali ke Menu Utama ATM.',
                'status_tag' => 'TRANSFER',
                'buttons' => [
                    'left' => ['label' => 'Kembali ke Menu', 'sub' => 'KLIK TOMBOL MANA SAJA', 'hint' => '<-----------'],
                    'center' => ['label' => 'Kembali ke Menu', 'sub' => 'KLIK TOMBOL MANA SAJA', 'hint' => '• MENU •'],
                    'right' => ['label' => 'Kembali ke Menu', 'sub' => 'KLIK TOMBOL MANA SAJA', 'hint' => '----------->'],
                ],
            ],
            default => [
                'title' => 'MENU UTAMA ATM BANK SONIC-ZK',
                'prompt' => 'Silakan pilih layanan perbankan dengan tombol KIRI, TENGAH, atau KANAN.',
                'status_tag' => 'MENU UTAMA',
                'buttons' => [
                    'left' => ['label' => 'Kembali ke Pengaturan', 'sub' => 'KIRI · SETTINGS', 'hint' => '<-----------'],
                    'center' => ['label' => 'Tarik Tunai', 'sub' => 'TENGAH · PENARIKAN', 'hint' => '• TARIK TUNAI •'],
                    'right' => ['label' => 'Transfer', 'sub' => 'KANAN · TRANSFER DANA', 'hint' => '----------->'],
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
