<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mp_terminals')) {
            return;
        }

        Schema::create('mp_terminals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('folio', 20)->nullable()->index();
            $table->string('serie', 80)->unique();
            $table->date('fecha_recibida')->nullable();
            $table->string('tramito', 120)->nullable();
            $table->string('nombre', 255)->nullable();
            $table->string('nombre_comercial', 255)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('direccion')->nullable();
            $table->date('fecha_registro')->nullable();
            $table->text('observaciones')->nullable();
            $table->unsignedInteger('cobros_unicos')->default(0);
            $table->decimal('pago_corte_1', 12, 2)->default(0);
            $table->decimal('pago_corte_2', 12, 2)->default(0);
            $table->json('hitos')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mp_terminals');
    }
};
