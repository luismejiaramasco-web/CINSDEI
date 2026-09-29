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
        Schema::table('quotation_items', function (Blueprint $table) {
            $table->string('sat_clave_prod_serv', 10)->nullable()->after('descripcion_item');
            $table->string('sat_clave_unidad', 5)->nullable()->after('sat_clave_prod_serv');
        });
    }

    public function down(): void
    {
        Schema::table('quotation_items', function (Blueprint $table) {
            $table->dropColumn(['sat_clave_prod_serv', 'sat_clave_unidad']);
        });
    }
};
