<?php

namespace App\Console\Commands;

use App\Services\MunicipiosDocumentsImporter;
use Illuminate\Console\Command;

class ImportMunicipiosDocuments extends Command
{
    protected $signature = 'cinsdei:import-documentos {path? : Ruta a MUNICPIOS.zip / MUNICIPIOS.zip o carpeta extraída}';

    protected $description = 'Importa los expedientes de documentos (PDF y DOCX) por afiliado desde MUNICPIOS.zip / MUNICIPIOS.zip';

    public function handle(MunicipiosDocumentsImporter $importer): int
    {
        $path = $this->argument('path') ?: $importer->resolveDefaultSource();

        if ($path === null || !file_exists($path)) {
            $this->error('No se encontró MUNICPIOS.zip / MUNICIPIOS.zip en la raíz del proyecto.');
            $this->line('Copia el ZIP a la raíz del proyecto o pasa su ruta como argumento.');
            return self::FAILURE;
        }

        $this->info("Importando documentos desde: {$path}");
        $stats = $importer->importFromPath($path);

        $this->info(sprintf(
            'Listo: %d documentos cargados en %d afiliados.',
            $stats['documents_imported'],
            $stats['clients_matched']
        ));

        if (!empty($stats['missing_clients'])) {
            $this->warn('Claves sin afiliado en BD: ' . implode(', ', $stats['missing_clients']));
        }
        if (!empty($stats['unmapped'])) {
            $this->warn('Archivos sin clasificar: ' . implode(', ', $stats['unmapped']));
        }

        return self::SUCCESS;
    }
}
