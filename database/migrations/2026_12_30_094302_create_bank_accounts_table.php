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
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('account_number', 24)->unique();
            $table->string('account_name', 120);
            $table->string('account_type', 24)->default('checking');
            $table->string('currency', 3)->default('IDR');
            $table->unsignedBigInteger('balance')->default(0);
            $table->unsignedBigInteger('daily_limit')->default(50_000_000);
            $table->boolean('is_primary')->default(false);
            $table->string('status', 24)->default('active');
            $table->timestamps();

            $table->index(['user_id', 'is_primary']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
