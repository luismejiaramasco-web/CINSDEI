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
        Schema::table('appointments', function (Blueprint $table) {
            if (!Schema::hasColumn('appointments', 'last_daily_notification_at')) {
                $table->date('last_daily_notification_at')->nullable()->after('is_notified');
            }
            if (!Schema::hasColumn('appointments', 'is_notified_10m')) {
                $table->boolean('is_notified_10m')->default(false)->after('last_daily_notification_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['last_daily_notification_at', 'is_notified_10m']);
        });
    }
};
