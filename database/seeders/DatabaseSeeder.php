<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\LedgerCategory;
use App\Enums\LedgerDirection;
use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Models\BankAccount;
use App\Models\LedgerTransaction;
use App\Models\Recipient;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with realistic multi-account banking data.
     */
    public function run(): void
    {
        $password = Hash::make('password');
        $pin = Hash::make('123456');

        $raka = User::query()->updateOrCreate(
            ['email' => 'raka@banksonic.test'],
            [
                'name' => 'Raka Pratama',
                'customer_code' => 'SNK-88401',
                'email_verified_at' => now(),
                'password' => $password,
                'transaction_pin' => $pin,
                'privacy_shield' => false,
                'eyewear_volume' => 65,
                'clicker_enabled' => true,
                'clicker_volume' => 50,
                'spatial_direction' => 'center',
                'auth_method' => 'pin',
            ],
        );

        $siti = User::query()->updateOrCreate(
            ['email' => 'siti@banksonic.test'],
            [
                'name' => 'Siti Nurhaliza',
                'customer_code' => 'SNK-88402',
                'email_verified_at' => now(),
                'password' => $password,
                'transaction_pin' => $pin,
                'privacy_shield' => false,
                'eyewear_volume' => 70,
                'clicker_enabled' => true,
                'clicker_volume' => 55,
                'spatial_direction' => 'center',
                'auth_method' => 'pin',
            ],
        );

        $andi = User::query()->updateOrCreate(
            ['email' => 'andi@banksonic.test'],
            [
                'name' => 'Andi Wijaya',
                'customer_code' => 'SNK-88403',
                'email_verified_at' => now(),
                'password' => $password,
                'transaction_pin' => $pin,
                'privacy_shield' => false,
                'eyewear_volume' => 65,
                'clicker_enabled' => true,
                'clicker_volume' => 50,
                'spatial_direction' => 'center',
                'auth_method' => 'pin',
            ],
        );

        $rakaChecking = BankAccount::query()->firstOrCreate(
            ['account_number' => '884010293841'],
            [
                'user_id' => $raka->id,
                'account_name' => 'Primary Checking',
                'account_type' => AccountType::Checking,
                'currency' => 'IDR',
                'balance' => 24_750_000,
                'daily_limit' => 50_000_000,
                'is_primary' => true,
                'status' => AccountStatus::Active,
            ],
        );

        $rakaSavings = BankAccount::query()->firstOrCreate(
            ['account_number' => '884055109024'],
            [
                'user_id' => $raka->id,
                'account_name' => 'Sonic Savings Vault',
                'account_type' => AccountType::Savings,
                'currency' => 'IDR',
                'balance' => 15_000_000,
                'daily_limit' => 25_000_000,
                'is_primary' => false,
                'status' => AccountStatus::Active,
            ],
        );

        $sitiChecking = BankAccount::query()->firstOrCreate(
            ['account_number' => '884020487712'],
            [
                'user_id' => $siti->id,
                'account_name' => 'Primary Checking',
                'account_type' => AccountType::Checking,
                'currency' => 'IDR',
                'balance' => 8_400_000,
                'daily_limit' => 50_000_000,
                'is_primary' => true,
                'status' => AccountStatus::Active,
            ],
        );

        BankAccount::query()->firstOrCreate(
            ['account_number' => '884030918274'],
            [
                'user_id' => $andi->id,
                'account_name' => 'Primary Checking',
                'account_type' => AccountType::Checking,
                'currency' => 'IDR',
                'balance' => 5_200_000,
                'daily_limit' => 50_000_000,
                'is_primary' => true,
                'status' => AccountStatus::Active,
            ],
        );

        $recipients = [
            [
                'user_id' => $raka->id,
                'bank_code' => 'SONIC',
                'bank_name' => 'Bank SONIC-ZK',
                'account_number' => '884020487712',
                'account_holder_name' => 'Siti Nurhaliza',
                'alias' => 'Siti Studio',
                'is_favorite' => true,
            ],
            [
                'user_id' => $raka->id,
                'bank_code' => 'SONIC',
                'bank_name' => 'Bank SONIC-ZK',
                'account_number' => '884030918274',
                'account_holder_name' => 'Andi Wijaya',
                'alias' => 'Andi Ops',
                'is_favorite' => true,
            ],
            [
                'user_id' => $raka->id,
                'bank_code' => 'BCA',
                'bank_name' => 'Bank Central Asia (BCA)',
                'account_number' => '5210489210',
                'account_holder_name' => 'Budi Santoso',
                'alias' => 'Budi Vendor',
                'is_favorite' => true,
            ],
            [
                'user_id' => $raka->id,
                'bank_code' => 'MANDIRI',
                'bank_name' => 'Bank Mandiri',
                'account_number' => '1370009481203',
                'account_holder_name' => 'Dina Permata',
                'alias' => 'Dina Payroll',
                'is_favorite' => false,
            ],
            [
                'user_id' => $siti->id,
                'bank_code' => 'SONIC',
                'bank_name' => 'Bank SONIC-ZK',
                'account_number' => '884010293841',
                'account_holder_name' => 'Raka Pratama',
                'alias' => 'Raka',
                'is_favorite' => true,
            ],
        ];

        foreach ($recipients as $recipient) {
            Recipient::query()->firstOrCreate(
                [
                    'user_id' => $recipient['user_id'],
                    'bank_code' => $recipient['bank_code'],
                    'account_number' => $recipient['account_number'],
                ],
                $recipient,
            );
        }

        if ($rakaChecking->ledgerTransactions()->doesntExist()) {
            LedgerTransaction::query()->create([
                'bank_account_id' => $rakaChecking->id,
                'direction' => LedgerDirection::Credit,
                'category' => LedgerCategory::Deposit,
                'amount' => 28_000_000,
                'balance_after' => 28_000_000,
                'counterparty_name' => 'PT Sonic Nusantara Payroll',
                'counterparty_bank' => 'Bank SONIC-ZK',
                'counterparty_account' => '884000010001',
                'reference_code' => 'DEP-20261224-PAY001',
                'description' => 'December Payroll Credit',
                'occurred_at' => now()->subDays(6),
            ]);

            $seededTransfer = Transfer::query()->create([
                'user_id' => $raka->id,
                'source_account_id' => $rakaChecking->id,
                'destination_account_id' => $sitiChecking->id,
                'recipient_bank_code' => 'SONIC',
                'recipient_bank_name' => 'Bank SONIC-ZK',
                'recipient_account_number' => '884020487712',
                'recipient_name' => 'Siti Nurhaliza',
                'transfer_type' => TransferType::Internal,
                'amount' => 1_750_000,
                'fee' => 0,
                'total_debit' => 1_750_000,
                'note' => 'Acoustic hardware prototype split',
                'reference_code' => 'TRF-20261227-SNK041',
                'nullifier' => '7B4C…92E1',
                'idempotency_key' => (string) Str::uuid(),
                'status' => TransferStatus::Completed,
                'authorized_at' => now()->subDays(3),
            ]);

            LedgerTransaction::query()->create([
                'bank_account_id' => $rakaChecking->id,
                'transfer_id' => $seededTransfer->id,
                'direction' => LedgerDirection::Debit,
                'category' => LedgerCategory::TransferOut,
                'amount' => 1_750_000,
                'balance_after' => 26_250_000,
                'counterparty_name' => 'Siti Nurhaliza',
                'counterparty_bank' => 'Bank SONIC-ZK',
                'counterparty_account' => '884020487712',
                'reference_code' => $seededTransfer->reference_code,
                'description' => $seededTransfer->note,
                'occurred_at' => now()->subDays(3),
            ]);

            LedgerTransaction::query()->create([
                'bank_account_id' => $sitiChecking->id,
                'transfer_id' => $seededTransfer->id,
                'direction' => LedgerDirection::Credit,
                'category' => LedgerCategory::TransferIn,
                'amount' => 1_750_000,
                'balance_after' => 8_400_000,
                'counterparty_name' => 'Raka Pratama',
                'counterparty_bank' => 'Bank SONIC-ZK',
                'counterparty_account' => '884010293841',
                'reference_code' => $seededTransfer->reference_code,
                'description' => $seededTransfer->note,
                'occurred_at' => now()->subDays(3),
            ]);

            LedgerTransaction::query()->create([
                'bank_account_id' => $rakaChecking->id,
                'direction' => LedgerDirection::Debit,
                'category' => LedgerCategory::TransferOut,
                'amount' => 1_500_000,
                'balance_after' => 24_750_000,
                'counterparty_name' => 'Budi Santoso',
                'counterparty_bank' => 'Bank Central Asia (BCA)',
                'counterparty_account' => '5210489210',
                'reference_code' => 'TRF-20261229-BCA019',
                'description' => 'Studio rent contribution',
                'occurred_at' => now()->subDay(),
            ]);

            LedgerTransaction::query()->create([
                'bank_account_id' => $rakaSavings->id,
                'direction' => LedgerDirection::Credit,
                'category' => LedgerCategory::Deposit,
                'amount' => 15_000_000,
                'balance_after' => 15_000_000,
                'counterparty_name' => 'Raka Pratama',
                'counterparty_bank' => 'Bank SONIC-ZK',
                'counterparty_account' => '884010293841',
                'reference_code' => 'DEP-20261220-SAV001',
                'description' => 'Emergency Vault Reserve',
                'occurred_at' => now()->subDays(10),
            ]);
        }
    }
}
