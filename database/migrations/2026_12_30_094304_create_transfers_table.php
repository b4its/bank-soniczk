<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->foreignId('destination_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('recipient_bank_code', 24);
            $table->string('recipient_bank_name', 120);
            $table->string('recipient_account_number', 32);
            $table->string('recipient_name', 120);
            $table->string('transfer_type', 24);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('fee')->default(0);
            $table->unsignedBigInteger('total_debit');
            $table->string('note', 160)->nullable();
            $table->string('reference_code', 40)->unique();
            $table->string('nullifier', 24)->nullable();
            $table->string('idempotency_key', 64)->unique();
            $table->string('status', 32)->default('pending_authorization');
            $table->timestamp('authorized_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'created_at']);
            $table->index(['source_account_id', 'status', 'authorized_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
