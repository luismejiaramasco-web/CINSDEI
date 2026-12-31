<?php

namespace App\Console\Commands;

use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use ZipArchive;

class ImportClientFiels extends Command
{
    protected $signature = 'sat:import-fiels
        {source : Ruta a carpeta o archivo .zip con carpetas de FIEL (.cer, .key, .txt)}
        {--overwrite : Sobrescribir también afiliados que ya tienen FIEL vigente}
        {--dry-run : Validar certificados, contraseñas y emparejamiento sin guardar cambios}';

    protected $description = 'Importa masivamente FIEL (e.firma: .cer, .key y contraseña desde .txt) validando llave/certificado con OpenSSL.';

    public function handle(): int
    {
        $source = (string) $this->argument('source');
        $overwrite = (bool) $this->option('overwrite');
        $dryRun = (bool) $this->option('dry-run');

        if (!file_exists($source)) {
            $this->error("No existe la ruta: {$source}");
            return self::FAILURE;
        }

        $tempDir = null;
        $scanRoot = $source;

        try {
            if (is_file($source) && strtolower(pathinfo($source, PATHINFO_EXTENSION)) === 'zip') {
                $tempDir = sys_get_temp_dir() . '/cinsdei_fiels_' . Str::random(10);
                if (!mkdir($tempDir, 0700, true)) {
                    $this->error("No se pudo crear carpeta temporal: {$tempDir}");
                    return self::FAILURE;
                }
                $zip = new ZipArchive();
                if ($zip->open($source) !== true) {
                    $this->error("No se pudo abrir el ZIP: {$source}");
                    return self::FAILURE;
                }
                $zip->extractTo($tempDir);
                $zip->close();
                $scanRoot = $tempDir;
            } elseif (!is_dir($source)) {
                $this->error('La ruta debe ser una carpeta o un archivo .zip.');
                return self::FAILURE;
            }

            $clients = Client::all(['id', 'clave', 'rfc', 'razon_social', 'fiel_cer_path', 'fiel_key_path', 'fiel_password', 'fiel_valid_to']);
            $clientsByRfc = [];
            $clientsByClave = [];
            foreach ($clients as $c) {
                $rfcKey = strtoupper(trim((string) $c->rfc));
                if ($rfcKey !== '') {
                    $clientsByRfc[$rfcKey] = $c;
                }
                $claveKey = ltrim(trim((string) $c->clave), '0') ?: '0';
                $clientsByClave[$claveKey] = $c;
            }

            $candidatesByClient = [];
            $unmatched = [];
            $errors = [];

            foreach ($this->findDirectoriesWithCer($scanRoot) as $dir) {
                $cerFiles = $this->filesWithExt($dir, 'cer');
                $keyFiles = $this->filesWithExt($dir, 'key');
                $txtFiles = $this->filesWithExt($dir, 'txt');

                // También buscar .txt en la carpeta padre inmediata si la subcarpeta no tiene .txt
                $parentDir = dirname($dir);
                if (empty($txtFiles) && $parentDir !== $dir && str_starts_with($parentDir, realpath($scanRoot) ?: $scanRoot)) {
                    $txtFiles = $this->filesWithExt($parentDir, 'txt');
                }

                $passwordCandidates = $this->extractPasswordCandidates($txtFiles);
                $relFolder = ltrim(str_replace($scanRoot, '', $dir), DIRECTORY_SEPARATOR) ?: basename($dir);

                if (empty($keyFiles)) {
                    $errors[] = [$relFolder, 'Sin archivo .key en la carpeta'];
                    continue;
                }

                foreach ($cerFiles as $cerPath) {
                    $certInfo = $this->parseCertificate($cerPath);
                    if ($certInfo === null) {
                        $errors[] = [$relFolder . '/' . basename($cerPath), 'No se pudo leer el certificado .cer'];
                        continue;
                    }

                    $client = $this->matchClient($certInfo['rfc'], $relFolder, $clientsByRfc, $clientsByClave);
                    if (!$client) {
                        $unmatched[] = [$relFolder, $certInfo['rfc'] ?: 'SIN_RFC', $certInfo['valid_to'] ?: '-', 'No existe afiliado con ese RFC/clave'];
                        continue;
                    }

                    $verified = $this->findMatchingKeyAndPassword($certInfo['pem'], $keyFiles, $passwordCandidates);

                    $candidatesByClient[$client->id][] = [
                        'client' => $client,
                        'folder' => $relFolder,
                        'cer_path' => $cerPath,
                        'key_path' => $verified['key_path'] ?? $keyFiles[0],
                        'password' => $verified['password'] ?? null,
                        'verified' => $verified !== null,
                        'rfc_cert' => $certInfo['rfc'],
                        'valid_to' => $certInfo['valid_to'],
                        'valid_to_ts' => $certInfo['valid_to_ts'],
                        'is_csd' => $certInfo['is_csd'],
                        'txt_count' => count($txtFiles),
                    ];
                }
            }

            if (empty($candidatesByClient) && empty($unmatched) && empty($errors)) {
                $this->warn('No se encontraron archivos .cer dentro de la ruta indicada.');
                return self::SUCCESS;
            }

            $todayTs = Carbon::now('America/Mexico_City')->startOfDay()->timestamp;
            $imported = 0;
            $skipped = 0;
            $failed = 0;
            $rows = [];

            ksort($candidatesByClient);

            foreach ($candidatesByClient as $clientId => $list) {
                usort($list, function (array $a, array $b) use ($todayTs): int {
                    // 1. Verificada (contraseña desbloquea .key y coincide con .cer) primero
                    if ($a['verified'] !== $b['verified']) {
                        return $b['verified'] <=> $a['verified'];
                    }
                    // 2. FIEL real antes que CSD
                    if ($a['is_csd'] !== $b['is_csd']) {
                        return $a['is_csd'] <=> $b['is_csd'];
                    }
                    // 3. Vigente antes que vencida
                    $aValid = ($a['valid_to_ts'] ?? 0) >= $todayTs;
                    $bValid = ($b['valid_to_ts'] ?? 0) >= $todayTs;
                    if ($aValid !== $bValid) {
                        return $bValid <=> $aValid;
                    }
                    // 4. Fecha de vencimiento más lejana primero
                    return ($b['valid_to_ts'] ?? 0) <=> ($a['valid_to_ts'] ?? 0);
                });

                $best = $list[0];
                /** @var Client $client */
                $client = $best['client'];
                $dupsNote = count($list) > 1 ? ' (elegida de ' . count($list) . ')' : '';

                if (!$best['verified']) {
                    $reason = $best['txt_count'] === 0
                        ? 'Sin archivo .txt de contraseña'
                        : 'Contraseña en .txt no abre .key o no coincide con .cer';
                    $rows[] = [$client->clave, $client->rfc, 'ERROR', $best['valid_to'] ?: '-', $reason . $dupsNote];
                    $failed++;
                    continue;
                }

                if ($best['is_csd']) {
                    $rows[] = [$client->clave, $client->rfc, 'OMITIDO', $best['valid_to'] ?: '-', 'Certificado parece CSD (no FIEL)' . $dupsNote];
                    $skipped++;
                    continue;
                }

                if (($best['valid_to_ts'] ?? 0) < $todayTs) {
                    $rows[] = [$client->clave, $client->rfc, 'VENCIDA', $best['valid_to'] ?: '-', 'FIEL vencida, no se cargó' . $dupsNote];
                    $skipped++;
                    continue;
                }

                $hasExistingValid = !empty($client->fiel_cer_path)
                    && !empty($client->fiel_key_path)
                    && !empty($client->fiel_password)
                    && Storage::disk('local')->exists($client->fiel_cer_path)
                    && Storage::disk('local')->exists($client->fiel_key_path)
                    && (!$client->fiel_valid_to || $client->fiel_valid_to->timestamp >= $todayTs);

                if ($hasExistingValid && !$overwrite) {
                    $rows[] = [$client->clave, $client->rfc, 'YA_TIENE', $client->fiel_valid_to?->format('Y-m-d') ?: '-', 'Ya tenía FIEL vigente (usa --overwrite para reemplazar)'];
                    $skipped++;
                    continue;
                }

                if (!$dryRun) {
                    $this->saveFielForClient($client, $best['cer_path'], $best['key_path'], $best['password'], $best['valid_to']);
                }

                $status = $dryRun ? 'LISTO (DRY)' : 'CARGADA';
                $rows[] = [$client->clave, $client->rfc, $status, $best['valid_to'] ?: '-', $best['folder'] . $dupsNote];
                $imported++;
            }

            $this->table(['Clave', 'RFC', 'Estado', 'Vence', 'Detalle'], $rows);

            if (!empty($unmatched)) {
                $this->newLine();
                $this->warn('Carpetas sin afiliado coincidente en BD:');
                $this->table(['Carpeta', 'RFC Cert', 'Vence', 'Motivo'], $unmatched);
            }

            if (!empty($errors)) {
                $this->newLine();
                $this->error('Carpetas con errores de lectura:');
                $this->table(['Carpeta', 'Motivo'], $errors);
            }

            $this->newLine();
            $modeLabel = $dryRun ? 'SIMULACRO' : 'IMPORTACIÓN';
            $this->info("{$modeLabel} finalizada: {$imported} cargada(s), {$skipped} omitida(s), {$failed} con error de contraseña/llave, " . count($unmatched) . ' sin afiliado.');

            return self::SUCCESS;
        } finally {
            if ($tempDir && is_dir($tempDir)) {
                $this->deleteDirectory($tempDir);
            }
        }
    }

    private function saveFielForClient(Client $client, string $cerAbsPath, string $keyAbsPath, string $password, ?string $validTo): void
    {
        $disk = Storage::disk('local');
        $dir = "sat-credentials/{$client->id}/fiel";
        $disk->makeDirectory($dir);

        $cerRel = "{$dir}/" . Str::random(40) . '.cer';
        $keyRel = "{$dir}/" . Str::random(40) . '.key';

        $disk->put($cerRel, (string) file_get_contents($cerAbsPath));
        $disk->put($keyRel, (string) file_get_contents($keyAbsPath));

        if ($client->fiel_cer_path && $client->fiel_cer_path !== $cerRel) {
            $disk->delete($client->fiel_cer_path);
        }
        if ($client->fiel_key_path && $client->fiel_key_path !== $keyRel) {
            $disk->delete($client->fiel_key_path);
        }

        $client->update([
            'fiel_cer_path' => $cerRel,
            'fiel_cer_name' => basename($cerAbsPath),
            'fiel_key_path' => $keyRel,
            'fiel_key_name' => basename($keyAbsPath),
            'fiel_password' => $password,
            'fiel_valid_to' => $validTo,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function findDirectoriesWithCer(string $root): array
    {
        $dirs = [];
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'cer') {
                $path = $file->getPath();
                if (!str_contains($path, '__MACOSX')) {
                    $dirs[$path] = true;
                }
            }
        }
        $list = array_keys($dirs);
        sort($list);
        return $list;
    }

    /**
     * @return array<int, string>
     */
    private function filesWithExt(string $dir, string $ext): array
    {
        $found = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || str_starts_with($entry, '._')) {
                continue;
            }
            $full = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_file($full) && strtolower(pathinfo($full, PATHINFO_EXTENSION)) === $ext) {
                $found[] = $full;
            }
        }
        sort($found);
        return $found;
    }

    /**
     * @return array{pem: string, rfc: string, valid_to: ?string, valid_to_ts: ?int, is_csd: bool}|null
     */
    private function parseCertificate(string $cerPath): ?array
    {
        $raw = @file_get_contents($cerPath);
        if ($raw === false || $raw === '') {
            return null;
        }
        $pem = str_contains($raw, 'BEGIN CERTIFICATE')
            ? $raw
            : "-----BEGIN CERTIFICATE-----\n" . chunk_split(base64_encode($raw), 64, "\n") . "-----END CERTIFICATE-----\n";

        $parsed = @openssl_x509_parse($pem);
        if (!is_array($parsed)) {
            return null;
        }

        $subject = $parsed['subject'] ?? [];
        $rawUid = is_array($subject['x500UniqueIdentifier'] ?? null)
            ? (string) reset($subject['x500UniqueIdentifier'])
            : (string) ($subject['x500UniqueIdentifier'] ?? '');

        $rfc = '';
        if (preg_match('/\b([A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3})\b/u', strtoupper($rawUid), $m)) {
            $rfc = $m[1];
        }

        $validToTs = !empty($parsed['validTo_time_t']) ? (int) $parsed['validTo_time_t'] : null;
        $validTo = $validToTs ? date('Y-m-d', $validToTs) : null;

        // En certificados SAT, los CSD llevan OU y NO incluyen keyAgreement / dataEncipherment
        $keyUsage = strtolower((string) ($parsed['extensions']['keyUsage'] ?? ''));
        $hasOu = !empty($subject['OU']);
        $isCsd = $hasOu && !str_contains($keyUsage, 'key agreement') && !str_contains($keyUsage, 'data encipherment');

        return [
            'pem' => $pem,
            'rfc' => $rfc,
            'valid_to' => $validTo,
            'valid_to_ts' => $validToTs,
            'is_csd' => $isCsd,
        ];
    }

    /**
     * @param  array<string, Client>  $clientsByRfc
     * @param  array<string, Client>  $clientsByClave
     */
    private function matchClient(string $certRfc, string $relFolder, array $clientsByRfc, array $clientsByClave): ?Client
    {
        if ($certRfc !== '' && isset($clientsByRfc[$certRfc])) {
            return $clientsByRfc[$certRfc];
        }

        // Respaldo: buscar RFC en el nombre de la carpeta
        if (preg_match('/\b([A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3})\b/u', strtoupper($relFolder), $m)) {
            if (isset($clientsByRfc[$m[1]])) {
                return $clientsByRfc[$m[1]];
            }
        }

        // Respaldo: buscar clave numérica al inicio del nombre de la carpeta (ej. "0001 FIEL_...")
        $base = basename($relFolder);
        if (preg_match('/^0*(\d{1,5})\b/', $base, $m)) {
            $key = $m[1] ?: '0';
            if (isset($clientsByClave[$key])) {
                return $clientsByClave[$key];
            }
        }

        return null;
    }

    /**
     * Extrae candidatos de contraseña desde todos los .txt de la carpeta.
     *
     * @param  array<int, string>  $txtFiles
     * @return array<int, string>
     */
    public static function extractPasswordCandidates(array $txtFiles): array
    {
        $candidates = [];
        $add = function (string $val) use (&$candidates): void {
            $v = trim($val);
            if ($v !== '' && strlen($v) <= 128) {
                $candidates[$v] = true;
            }
            $unquoted = trim($v, " \t\n\r\0\x0B\"'");
            if ($unquoted !== '' && strlen($unquoted) <= 128) {
                $candidates[$unquoted] = true;
            }
        };

        foreach ($txtFiles as $txtPath) {
            $raw = @file_get_contents($txtPath);
            if ($raw === false || $raw === '') {
                continue;
            }
            // Quitar BOM UTF-8 y normalizar Windows-1252 si aplica
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
            if (!mb_check_encoding($raw, 'UTF-8')) {
                $raw = mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1');
            }

            $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '') {
                    continue;
                }
                $add($trimmed);
                if (preg_match('/[:=]\s*(.+)$/', $trimmed, $m)) {
                    $add($m[1]);
                }
                // Último token si la línea tiene etiqueta separada por espacios (ej. "CONTRASEÑA MiPass123")
                $parts = preg_split('/\s+/', $trimmed) ?: [];
                if (count($parts) >= 2) {
                    $add((string) end($parts));
                }
            }
        }

        return array_keys($candidates);
    }

    /**
     * Prueba criptográficamente qué (.key, contraseña) desbloquea la llave y empata con el .cer.
     *
     * @param  array<int, string>  $keyFiles
     * @param  array<int, string>  $passwords
     * @return array{key_path: string, password: string}|null
     */
    private function findMatchingKeyAndPassword(string $cerPem, array $keyFiles, array $passwords): ?array
    {
        if (empty($passwords)) {
            return null;
        }

        foreach ($keyFiles as $keyPath) {
            foreach ($passwords as $pwd) {
                $keyPem = $this->decryptSatKeyToPem($keyPath, $pwd);
                if ($keyPem !== null && @openssl_x509_check_private_key($cerPem, $keyPem)) {
                    return [
                        'key_path' => $keyPath,
                        'password' => $pwd,
                    ];
                }
            }
        }

        return null;
    }

    private function decryptSatKeyToPem(string $keyPath, string $password): ?string
    {
        $raw = @file_get_contents($keyPath);
        if ($raw === false || $raw === '') {
            return null;
        }

        $inform = str_contains($raw, 'BEGIN ') ? 'PEM' : 'DER';
        $commands = [
            ['openssl', 'pkcs8', '-inform', $inform, '-in', $keyPath, '-passin', 'env:SAT_TEST_PASS', '-nocrypt'],
            ['openssl', 'pkcs8', '-inform', $inform, '-provider', 'legacy', '-provider', 'default', '-in', $keyPath, '-passin', 'env:SAT_TEST_PASS', '-nocrypt'],
        ];

        foreach ($commands as $cmd) {
            $proc = new Process($cmd, null, ['SAT_TEST_PASS' => $password]);
            $proc->setTimeout(10);
            $proc->run();
            if ($proc->isSuccessful()) {
                $out = $proc->getOutput();
                if (str_contains($out, 'BEGIN PRIVATE KEY') || str_contains($out, 'BEGIN RSA PRIVATE KEY')) {
                    return $out;
                }
            }
        }

        return null;
    }

    private function deleteDirectory(string $dir): void
    {
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }
}
