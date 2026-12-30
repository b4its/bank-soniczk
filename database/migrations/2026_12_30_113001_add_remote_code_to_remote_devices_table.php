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
        Schema::table('remote_devices', function (Blueprint $table) {
            $table->string('remote_code', 24)->nullable()->after('device_name')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('remote_devices', function (Blueprint $table) {
            $table->dropIndex(['remote_code']);
            $table->dropColumn('remote_code');
        });
    }
};
