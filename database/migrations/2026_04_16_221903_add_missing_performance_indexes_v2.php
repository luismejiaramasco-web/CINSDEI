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
            $table->index('rfc');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index('codigo');
            $table->index('nombre');
            $table->index('tipo');
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->index('folio');
            $table->index('status');
            $table->index('user_id');
            $table->index('client_id');
        });

        Schema::table('quotation_items', function (Blueprint $table) {
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['rfc']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['codigo']);
            $table->dropIndex(['nombre']);
            $table->dropIndex(['tipo']);
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->dropIndex(['folio']);
            $table->dropIndex(['status']);
            $table->dropIndex(['user_id']);
            $table->dropIndex(['client_id']);
        });

        Schema::table('quotation_items', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
        });
    }
};
