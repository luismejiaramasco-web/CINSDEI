<?php

use App\Services\ZenfiImporter;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $importer = new ZenfiImporter();
        $source = $importer->resolveDefaultSource();

        if ($source === null) {
            return;
        }

        $importer->importFromPath($source);
    }

    public function down(): void
    {
        // No eliminar reportes financieros operativos en rollback
    }
};
