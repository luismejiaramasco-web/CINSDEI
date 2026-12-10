<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('colonia')->nullable()->change();
            $table->string('calle')->nullable()->change();
            $table->string('cp', 10)->nullable()->change();
            $table->string('municipio')->nullable()->change();
            $table->string('estado')->nullable()->change();
            $table->string('regimen_fiscal')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('colonia')->nullable(false)->change();
            $table->string('calle')->nullable(false)->change();
            $table->string('cp', 5)->nullable(false)->change();
            $table->string('municipio')->nullable(false)->change();
            $table->string('estado')->nullable(false)->change();
            $table->string('regimen_fiscal')->nullable(false)->change();
        });
    }
};
