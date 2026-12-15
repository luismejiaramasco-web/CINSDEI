<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('puesto', 120)->nullable();
            $table->string('pin', 10)->unique();
            $table->string('hora_entrada', 5)->nullable(); // HH:MM ej. 09:00
            $table->unsignedSmallInteger('tolerancia_minutos')->default(10);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('tipo', 20); // entrada | comida_inicio | comida_fin | salida
            $table->timestamp('checked_at');
            $table->string('foto_path')->nullable();
            $table->boolean('es_retardo')->default(false);
            $table->unsignedSmallInteger('minutos_retardo')->default(0);
            $table->string('notas')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'checked_at']);
            $table->index('checked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employees');
    }
};
