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
        Schema::create('sepomex', function (Blueprint $table) {
            $table->id();
            $table->string('cp', 5);
            $table->string('asentamiento');
            $table->string('municipio');
            $table->string('estado');
            $table->string('ciudad')->nullable();
            $table->string('zona')->nullable();
            
            // Index for performance
            $table->index('cp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sepomex');
    }
};
