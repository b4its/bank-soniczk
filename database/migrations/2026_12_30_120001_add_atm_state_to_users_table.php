<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('atm_screen', 32)->default('menu')->after('auth_method');
            $table->unsignedBigInteger('atm_pending_amount')->nullable()->after('atm_screen');
            $table->timestamp('atm_processing_until')->nullable()->after('atm_pending_amount');
            $table->string('atm_last_reference', 64)->nullable()->after('atm_processing_until');
            $table->string('atm_last_nullifier', 32)->nullable()->after('atm_last_reference');
            $table->unsignedBigInteger('atm_last_amount')->nullable()->after('atm_last_nullifier');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'atm_screen',
                'atm_pending_amount',
                'atm_processing_until',
                'atm_last_reference',
                'atm_last_nullifier',
                'atm_last_amount',
            ]);
        });
    }
};
