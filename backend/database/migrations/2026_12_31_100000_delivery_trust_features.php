<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->unsignedInteger('attempt_no')->default(1)->after('id');
        });

        Schema::table('gps_positions', function (Blueprint $table) {
            $table->boolean('is_suspicious')->default(false)->after('speed_mps');
            $table->string('suspicious_reason', 120)->nullable()->after('is_suspicious');
        });
    }

    public function down(): void
    {
        Schema::table('gps_positions', function (Blueprint $table) {
            $table->dropColumn(['is_suspicious', 'suspicious_reason']);
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn('attempt_no');
        });
    }
};