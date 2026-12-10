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
        Schema::table('clients', function (Blueprint $table) {
            $table->json('bancos')->nullable()->after('email');
            $table->dropColumn(['remote_access_system', 'remote_access_id', 'remote_access_password']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('bancos');
            $table->string('remote_access_system')->nullable();
            $table->string('remote_access_id')->nullable();
            $table->string('remote_access_password')->nullable();
        });
    }
};

