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
        Schema::table('companies', function (Blueprint $table) {
            $table->string('sat_regimen_fiscal', 5)->nullable()->after('rfc');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->string('sat_regimen_fiscal', 5)->nullable()->after('rfc');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('sat_regimen_fiscal');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('sat_regimen_fiscal');
        });
    }
};
