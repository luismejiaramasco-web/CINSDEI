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
        Schema::table('products', function (Blueprint $table) {
            $table->string('codigo')->nullable()->after('user_id');
            $table->string('modelo')->nullable()->after('nombre');
            $table->string('marca')->nullable()->after('modelo');
            $table->foreignId('tax_id')->nullable()->constrained('taxes')->onDelete('set null')->after('sat_clave_unidad');
            $table->text('comentarios')->nullable()->after('tax_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['tax_id']);
            $table->dropColumn(['codigo', 'modelo', 'marca', 'tax_id', 'comentarios']);
        });
    }
};
