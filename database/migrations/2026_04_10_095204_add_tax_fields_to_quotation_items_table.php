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
        Schema::table('quotation_items', function (Blueprint $table) {
            if (!Schema::hasColumn('quotation_items', 'tax_id')) {
                $table->foreignId('tax_id')->nullable()->constrained('taxes')->onDelete('set null')->after('product_id');
            }
            if (!Schema::hasColumn('quotation_items', 'tax_amount')) {
                $table->decimal('tax_amount', 15, 2)->default(0)->after('precio_unitario');
            }
            if (!Schema::hasColumn('quotation_items', 'total_con_tax')) {
                $table->decimal('total_con_tax', 15, 2)->default(0)->after('tax_amount');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quotation_items', function (Blueprint $table) {
            $table->dropForeign(['tax_id']);
            $table->dropColumn(['tax_id', 'tax_amount', 'total_con_tax']);
        });
    }
};
