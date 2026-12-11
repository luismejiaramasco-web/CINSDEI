<?php

use App\Services\BancosExcelImporter;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $importer = new BancosExcelImporter();
        $source = $importer->resolveDefaultSource();

        if ($source === null) {
            return;
        }

        $importer->importFromPath($source);
    }

    public function down(): void
    {
        // No eliminar datos operativos de afiliados ni terminales en rollback
    }
};
