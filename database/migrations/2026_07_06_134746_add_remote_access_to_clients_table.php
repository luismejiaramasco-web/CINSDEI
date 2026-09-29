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
            $table->string('remote_access_system')->nullable()->after('email'); // AnyDesk, TeamViewer, RustDesk
            $table->string('remote_access_id')->nullable()->after('remote_access_system');
            $table->string('remote_access_password')->nullable()->after('remote_access_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['remote_access_system', 'remote_access_id', 'remote_access_password']);
        });
    }
};
