<?php

use App\Services\MunicipiosDocumentsImporter;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $importer = new MunicipiosDocumentsImporter();
        $source = $importer->resolveDefaultSource();

        if ($source === null) {
            return;
        }

        $importer->importFromPath($source);
    }

    public function down(): void
    {
        // No eliminar documentos operativos del expediente en rollback
    }
};
