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
        Schema::table('quotations', function (Blueprint $table) {
            $table->string('moneda')->default('MXN')->after('folio');
            $table->decimal('tipo_cambio', 15, 4)->default(1.0000)->after('moneda');
            $table->string('terminos_pago')->nullable()->after('tipo_cambio');
            $table->string('vendedor')->nullable()->after('terminos_pago');
            $table->string('metodo_pago')->nullable()->after('vendedor');
            $table->string('forma_pago')->nullable()->after('metodo_pago');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn(['moneda', 'tipo_cambio', 'terminos_pago', 'vendedor', 'metodo_pago', 'forma_pago']);
        });
    }
};
