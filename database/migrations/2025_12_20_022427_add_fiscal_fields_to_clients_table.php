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
            // Campo para distinguir entre Persona Física o Moral
            // Lo ponemos después del ID para que esté al principio
            $table->string('tipo_persona')->default('fisica')->after('id');

            // Campo JSON para guardar múltiples contactos (nombre, whats, correo, etc.)
            // Lo ponemos después de teléfono (o al final si prefieres)
            $table->json('contactos')->nullable()->after('telefono');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // Si hacemos rollback, eliminamos estas columnas
            $table->dropColumn(['tipo_persona', 'contactos']);
        });
    }
};