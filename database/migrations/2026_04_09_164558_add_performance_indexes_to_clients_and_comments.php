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
            // Index for faster search by business name
            $table->index('razon_social');
        });

        Schema::table('client_comments', function (Blueprint $table) {
            // Composite index for optimized retrieval of recent client history
            $table->index(['client_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['razon_social']);
        });

        Schema::table('client_comments', function (Blueprint $table) {
            $table->dropIndex(['client_id', 'created_at']);
        });
    }
};
