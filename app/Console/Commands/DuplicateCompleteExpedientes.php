<?php

namespace App\Console\Commands;

use App\Services\MunicipiosDocumentsImporter;
use Illuminate\Console\Command;

class DuplicateCompleteExpedientes extends Command
{
    protected $signature = 'cinsdei:duplicar-expedientes {--year= : Limitar a un año específico (ej. 2026)}';

    protected $description = 'Duplica a los 12 meses del año los documentos fijos de afiliados con expediente completo (excluye Opinión de Cumplimiento, Comprobante de Domicilio y Constancia Fiscal)';

    public function handle(MunicipiosDocumentsImporter $importer): int
    {
        $yearOpt = $this->option('year');
        $year = ($yearOpt !== null && $yearOpt !== '') ? (int) $yearOpt : null;

        $stats = $importer->duplicateCompleteExpedientesAcrossYear(null, $year);

        $this->info(sprintf(
            'Listo: %d documentos duplicados en %d afiliados con expediente completo.',
            $stats['documents_created'],
            $stats['clients_processed']
        ));

        return self::SUCCESS;
    }
}
