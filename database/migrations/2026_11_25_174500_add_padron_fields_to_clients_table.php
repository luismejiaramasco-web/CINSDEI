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
            $table->string('clave', 50)->nullable()->after('id');
            $table->string('curp', 20)->nullable()->after('rfc');
            $table->text('especialidades')->nullable()->after('razon_social');
            $table->text('actividades_padron')->nullable()->after('especialidades');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['clave', 'curp', 'especialidades', 'actividades_padron']);
        });
    }
};
