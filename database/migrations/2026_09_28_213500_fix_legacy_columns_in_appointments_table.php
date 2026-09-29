<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('appointments')) {
            if (Schema::hasColumn('appointments', 'scheduled_at')) {
                Schema::table('appointments', function (Blueprint $table) {
                    $table->dateTime('scheduled_at')->nullable()->default(null)->change();
                });
            }

            if (DB::getDriverName() === 'mysql') {
                $requiredColumns = ['id', 'user_id', 'title', 'start_time', 'end_time'];
                $columns = DB::select('SHOW COLUMNS FROM appointments');

                foreach ($columns as $column) {
                    $field = $column->Field;
                    if (!in_array($field, $requiredColumns) && $column->Null === 'NO' && $column->Default === null && empty($column->Extra)) {
                        DB::statement("ALTER TABLE `appointments` MODIFY `{$field}` {$column->Type} NULL DEFAULT NULL");
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No destructivo
    }
};
