<?php

namespace App\Console\Commands;

use App\Services\ZenfiImporter;
use Illuminate\Console\Command;

class ImportZenfi extends Command
{
    protected $signature = 'cinsdei:import-zenfi {path? : Ruta a ZENFIS*.zip o carpeta extraída}';

    protected $description = 'Importa el concentrado Excel de ZENFIS y todas las capturas fotográficas a Observaciones Financieras';

    public function handle(ZenfiImporter $importer): int
    {
        $path = $this->argument('path') ?: $importer->resolveDefaultSource();

        if ($path === null || !file_exists($path)) {
            $this->error('No se encontró ZENFIS*.zip ni la carpeta ZENFIS en la raíz del proyecto.');
            $this->line('Copia el ZIP a la raíz del proyecto o pasa su ruta como argumento.');
            return self::FAILURE;
        }

        $this->info("Importando ZENFIS desde: {$path}");
        $stats = $importer->importFromPath($path);

        $this->info(sprintf(
            'Listo: %d registros sincronizados (%d vinculados a afiliados) y %d capturas importadas.',
            $stats['reports_synced'],
            $stats['clients_linked'],
            $stats['images_imported']
        ));

        return self::SUCCESS;
    }
}
