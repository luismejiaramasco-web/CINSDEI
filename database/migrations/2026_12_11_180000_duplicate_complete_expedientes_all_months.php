<?php

use App\Services\MunicipiosDocumentsImporter;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new MunicipiosDocumentsImporter())->duplicateCompleteExpedientesAcrossYear();
    }

    public function down(): void
    {
        // No eliminar documentos operativos del expediente en rollback
    }
};
