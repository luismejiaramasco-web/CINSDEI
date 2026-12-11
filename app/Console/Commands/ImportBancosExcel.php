<?php

namespace App\Console\Commands;

use App\Services\BancosExcelImporter;
use Illuminate\Console\Command;

class ImportBancosExcel extends Command
{
    protected $signature = 'cinsdei:import-bancos {path? : Ruta al ZIP o carpeta con los archivos Excel}';

    protected $description = 'Importa los 48 Excel bancarios y la hoja de Terminales Mercado Pago al sistema';

    public function handle(BancosExcelImporter $importer): int
    {
        $path = $this->argument('path') ?: $importer->resolveDefaultSource();

        if ($path === null || !file_exists($path)) {
            $this->error('No se encontró el archivo ZIP ni la carpeta CINSDEI con los Excel.');
            $this->line('Coloca CINSDEI-20261211T164152Z-1-001.zip en la raíz del proyecto o pasa la ruta como argumento.');
            return self::FAILURE;
        }

        $this->info("Importando datos desde: {$path}");
        $stats = $importer->importFromPath($path);

        $this->info(sprintf(
            'Listo: %d afiliados actualizados, %d creados, %d productos bancarios y %d terminales MP.',
            $stats['clients_updated'],
            $stats['clients_created'],
            $stats['bank_entries'],
            $stats['terminals_upserted']
        ));

        return self::SUCCESS;
    }
}
