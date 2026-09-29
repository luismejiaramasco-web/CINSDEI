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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            
            // --- DATOS FISCALES (SAT MÉXICO) ---
            // El RFC es único para evitar clientes duplicados
            $table->string('rfc', 13)->unique(); 
            $table->string('razon_social');
            $table->string('regimen_fiscal'); // Ej: 601 - General de Ley

            // --- DOMICILIO ---
            $table->string('cp', 5); // Código postal de 5 dígitos
            $table->string('calle');
            $table->string('numero_ext')->nullable(); // Nullable porque a veces es S/N
            $table->string('numero_int')->nullable(); // Nullable (Interior)
            $table->string('colonia');
            $table->string('municipio');
            $table->string('estado');

            // --- CONTACTO ---
            $table->string('telefono')->nullable();
            $table->string('email')->nullable();

            // --- AUDITORÍA ---
            // Esto crea la relación con la tabla 'users' automáticamente.
            // Así sabrás qué vendedor dio de alta al cliente.
            $table->foreignId('user_id')->constrained(); 

            $table->timestamps(); // Fecha de creación y actualización
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};