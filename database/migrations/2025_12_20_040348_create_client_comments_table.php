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
        Schema::create('client_comments', function (Blueprint $table) {
            $table->id();

            // 1. Relación: A qué cliente pertenece
            // 'constrained' busca la tabla clients automáticamente.
            // 'onDelete(cascade)' borra los comentarios si eliminas al cliente.
            $table->foreignId('client_id')->constrained()->onDelete('cascade');

            // 2. Relación: Quién escribió el comentario
            $table->foreignId('user_id')->constrained();

            // 3. El contenido del comentario
            $table->text('content');

            // 4. Fechas (created_at guarda automáticamente cuándo se hizo)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_comments');
    }
};