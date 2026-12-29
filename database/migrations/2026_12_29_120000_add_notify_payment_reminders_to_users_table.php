<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'notify_payment_reminders')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('notify_payment_reminders')->default(false)->after('activo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'notify_payment_reminders')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('notify_payment_reminders');
            });
        }
    }
};
