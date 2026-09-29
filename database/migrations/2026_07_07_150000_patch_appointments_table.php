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
        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table) {
                if (!Schema::hasColumn('appointments', 'assigned_user_id')) {
                    $table->foreignId('assigned_user_id')->after('user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('appointments', 'client_id')) {
                    $table->foreignId('client_id')->after('assigned_user_id')->nullable()->constrained()->nullOnDelete();
                }
                if (!Schema::hasColumn('appointments', 'is_notified')) {
                    $table->boolean('is_notified')->default(false);
                }
                if (!Schema::hasColumn('appointments', 'status')) {
                    $table->string('status')->default('pending');
                }
                if (!Schema::hasColumn('appointments', 'description')) {
                    $table->text('description')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
