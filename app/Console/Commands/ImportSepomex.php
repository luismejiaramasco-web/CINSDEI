<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class ImportSepomex extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-sepomex {--file=CPdescarga.txt : The path to the SEPOMEX TXT file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Importa la base de datos de SEPOMEX desde un archivo TXT';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $file = $this->option('file');
        $filePath = base_path($file);

        if (!file_exists($filePath)) {
            $this->error("No se encontr el archivo en: {$filePath}");
            return Command::FAILURE;
        }

        $this->info("Limpiando la tabla 'sepomex'...");
        DB::table('sepomex')->truncate();

        $this->info("Iniciando importacin desde {$file}...");

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            $this->error("No se pudo abrir el archivo.");
            return Command::FAILURE;
        }

        $bar = $this->output->createProgressBar();
        $bar->start();

        // Usamos LazyCollection para leer el archivo lnea por lnea sin agotar la memoria
        LazyCollection::make(function () use ($handle) {
            $lineCount = 0;
            while (($line = fgets($handle)) !== false) {
                $lineCount++;
                // Saltamos las primeras 2 lneas (Aviso de derechos y encabezados)
                if ($lineCount <= 2) {
                    continue;
                }
                yield $line;
            }
            fclose($handle);
        })
        ->chunk(1000)
        ->each(function ($chunk) use ($bar) {
            $dataToInsert = [];

            foreach ($chunk as $line) {
                // Convertimos de ISO-8859-1 a UTF-8 para manejar acentos mexicanos
                $line = mb_convert_encoding($line, 'UTF-8', 'ISO-8859-1');
                $fields = explode('|', trim($line));

                // d_codigo (0) | d_asenta (1) | d_tipo_asenta (2) | D_mnpio (3) | d_estado (4) | d_ciudad (5) | ... | d_zona (13)
                if (count($fields) >= 14) {
                    $dataToInsert[] = [
                        'cp' => $fields[0],
                        'asentamiento' => $fields[1],
                        'municipio' => $fields[3],
                        'estado' => $fields[4],
                        'ciudad' => $fields[5] ?: null,
                        'zona' => $fields[13] ?: null,
                    ];
                }
            }

            if (!empty($dataToInsert)) {
                DB::table('sepomex')->insert($dataToInsert);
                $bar->advance(count($dataToInsert));
            }
        });

        $bar->finish();
        $this->newLine();
        $this->info("Importacin completada exitosamente.");

        return Command::SUCCESS;
    }
}
