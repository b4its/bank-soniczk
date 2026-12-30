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
        Schema::table('users', function (Blueprint $table) {
            $table->string('customer_code', 24)->unique()->after('email');
            $table->string('transaction_pin')->nullable()->after('password');
            $table->boolean('privacy_shield')->default(false)->after('transaction_pin');
            $table->unsignedTinyInteger('eyewear_volume')->default(65)->after('privacy_shield');
            $table->boolean('clicker_enabled')->default(true)->after('eyewear_volume');
            $table->unsignedTinyInteger('clicker_volume')->default(50)->after('clicker_enabled');
            $table->string('spatial_direction', 16)->default('center')->after('clicker_volume');
            $table->string('auth_method', 24)->default('pin')->after('spatial_direction');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'customer_code',
                'transaction_pin',
                'privacy_shield',
                'eyewear_volume',
                'clicker_enabled',
                'clicker_volume',
                'spatial_direction',
                'auth_method',
            ]);
        });
    }
};
