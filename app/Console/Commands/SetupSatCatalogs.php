<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class SetupSatCatalogs extends Command
{
    protected $signature = 'setup:sat-catalogs';
    protected $description = 'Descarga y configura la base de datos de catálogos del SAT';

    public function handle()
    {
        $url = 'https://github.com/phpcfdi/resources-sat-catalogs/releases/latest/download/catalogs.db.bz2';
        $directory = storage_path('app/phpcfdi');
        $compressedFile = "$directory/catalogs.db.bz2";
        $targetFile = "$directory/catalogs.db";

        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $this->info("Descargando base de datos desde: $url");

        try {
            $response = Http::timeout(300)->get($url);

            if ($response->failed()) {
                $this->error("Error al descargar el archivo: " . $response->status());
                return 1;
            }

            File::put($compressedFile, $response->body());
            $this->info("Archivo descargado con éxito.");

            // Descomprimir usando PHP o Bunzip2 si está disponible
            $this->info("Descomprimiendo base de datos...");
            
            if (function_exists('bzopen')) {
                $bz = bzopen($compressedFile, 'r');
                $out = fopen($targetFile, 'w');
                while (!feof($bz)) {
                    fwrite($out, bzread($bz, 4096));
                }
                bzclose($bz);
                fclose($out);
            } else {
                // Fallback a comando de sistema
                $safeFile = escapeshellarg($compressedFile);
                shell_exec("bunzip2 -f $safeFile");
                // Si bunzip2 renombró el archivo:
                if (File::exists("$directory/catalogs.db")) {
                    $this->info("Descompresión vía sistema completada.");
                } else {
                    $this->error("No se pudo descomprimir el archivo. Asegúrate de tener la extensión bz2 de PHP o bunzip2 instalado.");
                    return 1;
                }
            }

            if (File::exists($compressedFile)) {
                File::delete($compressedFile);
            }

            $this->info("Base de datos de catálogos del SAT configurada correctamente en: $targetFile");
            return 0;

        } catch (\Exception $e) {
            $this->error("Ocurrió un error: " . $e->getMessage());
            return 1;
        }
    }
}
