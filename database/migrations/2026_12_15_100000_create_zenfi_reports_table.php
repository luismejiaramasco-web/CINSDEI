<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zenfi_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('clave', 20)->unique();
            $table->string('nombre_completo');
            $table->date('fecha_consulta')->nullable();
            $table->unsignedSmallInteger('puntos')->nullable();
            $table->string('estatus_calificacion')->nullable();
            $table->unsignedSmallInteger('cuentas_activas')->nullable();
            $table->unsignedSmallInteger('consultas_buro')->nullable();
            $table->unsignedSmallInteger('alertas')->nullable();
            $table->decimal('puntualidad', 5, 2)->nullable();
            $table->decimal('uso_creditos', 6, 2)->nullable();
            $table->unsignedSmallInteger('anos_experiencia')->nullable();
            $table->json('detalle_cuentas')->nullable();
            $table->json('images')->nullable();
            $table->json('ai_analysis')->nullable();
            $table->timestamp('ai_generated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zenfi_reports');
    }
};
