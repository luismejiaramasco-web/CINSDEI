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
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('products');
        Schema::dropIfExists('series');
        Schema::dropIfExists('taxes');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Operación destructiva solicitada por el usuario
    }
};

