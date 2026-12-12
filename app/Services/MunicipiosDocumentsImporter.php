<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class MunicipiosDocumentsImporter
{
    public const DOCUMENT_TITLES = [
        'datos_bancarios' => 'Datos Bancarios (Carátula)',
        'opinion_cumplimiento' => 'Opinión de Cumplimiento',
        'padron_proveedores' => 'Padrón de Proveedores',
        'comprobante_domicilio' => 'Comprobante de Domicilio',
        'ine' => 'INE / Identificación',
        'hoja_membretada' => 'Hoja Membretada (PDF)',
        'hoja_membretada_docx' => 'Hoja Membretada (Word)',
        'tarjeta_presentacion' => 'Tarjeta de Presentación',
        'constancia_fiscal' => 'Constancia Situación Fiscal',
    ];

    /**
     * Documentos con vigencia mensual/periódica que NO se duplican al resto del año.
     */
    public const EXCLUDED_ANNUAL_DUPLICATION_TYPES = [
        'opinion_cumplimiento',
        'comprobante_domicilio',
        'constancia_fiscal',
    ];

    /**
     * Localiza MUNICPIOS.zip, MUNICIPIOS.zip o carpeta extraída en la raíz del proyecto.
     */
    public function resolveDefaultSource(): ?string
    {
        $candidates = [
            base_path('MUNICIPIOS.zip'),
            base_path('MUNICPIOS.zip'),
            base_path('MUNICIPIOS'),
            base_path('MUNICPIOS'),
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        $zips = array_merge(
            glob(base_path('MUNIC*.zip')) ?: [],
            glob(base_path('munic*.zip')) ?: []
        );
        if (!empty($zips)) {
            rsort($zips);
            return $zips[0];
        }

        return null;
    }

    /**
     * Analiza el ZIP o carpeta y devuelve la lista clasificada sin escribir archivos ni BD.
     *
     * @return array{
     *   documents: list<array{
     *     clave: string,
     *     entry_name: string,
     *     document_type: string,
     *     title: string,
     *     file_name: string,
     *     file_extension: string,
     *     file_size: int,
     *     year: int,
     *     month: int
     *   }>,
     *   unmapped: list<string>,
     *   affiliates: list<string>
     * }
     */
    public function parseSource(string $sourcePath): array
    {
        $rawEntries = $this->collectEntries($sourcePath);
        $monthlyLatestByClave = [];
        $prelim = [];
        $unmapped = [];

        foreach ($rawEntries as $entry) {
            $relPath = $entry['rel_path'];
            $parts = array_values(array_filter(explode('/', str_replace('\\', '/', $relPath)), static fn (string $p): bool => $p !== ''));

            if (count($parts) < 2) {
                continue;
            }

            // Soportar tanto MUNICPIOS/0002/... como 0002/... directo
            $claveIdx = preg_match('/^\d{1,5}$/', $parts[0]) ? 0 : (isset($parts[1]) && preg_match('/^\d{1,5}$/', $parts[1]) ? 1 : -1);
            if ($claveIdx === -1) {
                continue;
            }

            $clave = str_pad($parts[$claveIdx], 4, '0', STR_PAD_LEFT);
            $rest = array_slice($parts, $claveIdx + 1);
            if (empty($rest)) {
                continue;
            }

            $fileName = end($rest);
            $subFolder = count($rest) >= 2 ? strtoupper($rest[0]) : '';
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $docType = $this->classifyDocument($subFolder, $fileName, $ext);

            if ($docType === null) {
                $unmapped[] = $relPath;
                continue;
            }

            $mtime = $entry['mtime'] > 0 ? $entry['mtime'] : time();
            $year = (int) gmdate('Y', $mtime);
            $month = (int) gmdate('n', $mtime);
            $isMonthly = in_array($docType, ['constancia_fiscal', 'opinion_cumplimiento'], true);

            if ($isMonthly && preg_match('/^0?(\d{2})\b/', $fileName, $m)) {
                $parsedMonth = (int) $m[1];
                if ($parsedMonth >= 1 && $parsedMonth <= 12) {
                    $month = $parsedMonth;
                }
            }

            if ($isMonthly) {
                $periodKey = $year * 100 + $month;
                if (!isset($monthlyLatestByClave[$clave]) || $periodKey > $monthlyLatestByClave[$clave]['key']) {
                    $monthlyLatestByClave[$clave] = ['year' => $year, 'month' => $month, 'key' => $periodKey];
                }
            }

            $prelim[] = [
                'clave' => $clave,
                'entry_name' => $entry['entry_name'],
                'document_type' => $docType,
                'title' => self::DOCUMENT_TITLES[$docType] ?? $docType,
                'file_name' => $fileName,
                'file_extension' => $ext,
                'file_size' => $entry['size'],
                'year' => $year,
                'month' => $month,
                'is_monthly' => $isMonthly,
            ];
        }

        // Ubicar los documentos base (INE, Datos Bancarios, Domicilio, Padrón, Hoja Membretada, Tarjeta)
        // en el mes más reciente del expediente del afiliado para que el expediente salga completo.
        $documents = [];
        $affiliatesMap = [];

        foreach ($prelim as $item) {
            $clave = $item['clave'];
            $affiliatesMap[$clave] = true;

            if (!$item['is_monthly'] && isset($monthlyLatestByClave[$clave])) {
                $item['year'] = $monthlyLatestByClave[$clave]['year'];
                $item['month'] = $monthlyLatestByClave[$clave]['month'];
            }

            unset($item['is_monthly']);
            $documents[] = $item;
        }

        $affiliates = array_keys($affiliatesMap);
        sort($affiliates);

        return [
            'documents' => $documents,
            'unmapped' => $unmapped,
            'affiliates' => $affiliates,
        ];
    }

    /**
     * Extrae todos los archivos al disco public y registra/actualiza client_documents.
     *
     * @return array{
     *   clients_matched: int,
     *   documents_imported: int,
     *   missing_clients: list<string>,
     *   unmapped: list<string>,
     *   source: string
     * }
     */
    public function importFromPath(string $sourcePath): array
    {
        $parsed = $this->parseSource($sourcePath);

        $user = User::first() ?? User::firstOrCreate(
            ['email' => 'admin@cinsdei.com'],
            [
                'name' => 'Administrador CINSDEI',
                'rol' => User::ROL_ADMIN,
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        // Índice de clientes por clave normalizada a 4 dígitos
        $clientByClave = [];
        foreach (Client::select('id', 'clave', 'constancia_path')->get() as $c) {
            $cl = trim((string) ($c->clave ?? ''));
            if ($cl !== '' && preg_match('/^\d+$/', $cl)) {
                $clientByClave[str_pad($cl, 4, '0', STR_PAD_LEFT)] = $c;
            }
        }

        $isDir = is_dir($sourcePath);
        $zip = null;
        if (!$isDir) {
            $zip = new \ZipArchive();
            if ($zip->open($sourcePath) !== true) {
                throw new \RuntimeException("No se pudo abrir el archivo ZIP: {$sourcePath}");
            }
        }

        $matchedClients = [];
        $missingClients = [];
        $imported = 0;
        $latestCsfByClient = [];

        try {
            $disk = Storage::disk('public');

            foreach ($parsed['documents'] as $doc) {
                $clave = $doc['clave'];
                $client = $clientByClave[$clave] ?? null;

                if ($client === null) {
                    $missingClients[$clave] = true;
                    continue;
                }

                $binary = $isDir
                    ? @file_get_contents($doc['entry_name'])
                    : $zip->getFromName($doc['entry_name']);

                if ($binary === false) {
                    continue;
                }

                $monthStr = str_pad((string) $doc['month'], 2, '0', STR_PAD_LEFT);
                $ext = $doc['file_extension'] !== '' ? $doc['file_extension'] : 'bin';
                $safeName = $doc['document_type'] . '_' . $doc['year'] . '_' . $monthStr . '.' . $ext;
                $storagePath = "expedientes/clientes/{$client->id}/{$doc['year']}/{$monthStr}/{$safeName}";

                $disk->put($storagePath, $binary);

                $existing = ClientDocument::where('client_id', $client->id)
                    ->where('document_type', $doc['document_type'])
                    ->where('year', $doc['year'])
                    ->where('month', $doc['month'])
                    ->first();

                if ($existing) {
                    if ($existing->file_path && $existing->file_path !== $storagePath) {
                        $existing->deleteFileIfUnreferenced();
                    }
                    $existing->update([
                        'user_id' => $user->id,
                        'title' => $doc['title'],
                        'file_path' => $storagePath,
                        'file_name' => $doc['file_name'],
                        'file_extension' => $ext,
                        'file_size' => strlen($binary),
                    ]);
                } else {
                    ClientDocument::create([
                        'client_id' => $client->id,
                        'user_id' => $user->id,
                        'document_type' => $doc['document_type'],
                        'title' => $doc['title'],
                        'file_path' => $storagePath,
                        'file_name' => $doc['file_name'],
                        'file_extension' => $ext,
                        'file_size' => strlen($binary),
                        'year' => $doc['year'],
                        'month' => $doc['month'],
                    ]);
                }

                if ($doc['document_type'] === 'constancia_fiscal') {
                    $periodKey = $doc['year'] * 100 + $doc['month'];
                    if (!isset($latestCsfByClient[$client->id]) || $periodKey >= $latestCsfByClient[$client->id]['key']) {
                        $latestCsfByClient[$client->id] = ['path' => $storagePath, 'key' => $periodKey, 'client' => $client];
                    }
                }

                $matchedClients[$client->id] = true;
                $imported++;
            }

            // Actualizar constancia_path con la CSF más reciente si el afiliado aún no la tiene ligada
            foreach ($latestCsfByClient as $info) {
                $c = $info['client'];
                if (empty($c->constancia_path)) {
                    $c->update(['constancia_path' => $info['path']]);
                }
            }
        } finally {
            if ($zip !== null) {
                $zip->close();
            }
        }

        $missingList = array_keys($missingClients);
        sort($missingList);

        return [
            'clients_matched' => count($matchedClients),
            'documents_imported' => $imported,
            'missing_clients' => $missingList,
            'unmapped' => $parsed['unmapped'],
            'source' => $sourcePath,
        ];
    }

    /**
     * Para todo afiliado con expediente completo (9/9) en algún mes de un año,
     * duplica los 6 documentos fijos a los 12 meses de ese mismo año (omitiendo
     * opinión de cumplimiento, comprobante de domicilio y constancia fiscal).
     *
     * @return array{clients_processed: int, documents_created: int}
     */
    public function duplicateCompleteExpedientesAcrossYear(?int $onlyClientId = null, ?int $onlyYear = null): array
    {
        $requiredTypes = array_keys(self::DOCUMENT_TITLES);
        $requiredCount = count($requiredTypes);
        $duplicableTypes = array_values(array_diff($requiredTypes, self::EXCLUDED_ANNUAL_DUPLICATION_TYPES));

        $query = ClientDocument::query();
        if ($onlyClientId !== null) {
            $query->where('client_id', $onlyClientId);
        }
        if ($onlyYear !== null) {
            $query->where('year', $onlyYear);
        }

        $grouped = [];
        foreach ($query->get() as $doc) {
            $grouped[(int) $doc->client_id][(int) $doc->year][(int) $doc->month][(string) $doc->document_type] = $doc;
        }

        $clientsProcessed = [];
        $documentsCreated = 0;

        foreach ($grouped as $clientId => $years) {
            foreach ($years as $year => $months) {
                $completeMonths = [];
                foreach ($months as $month => $docsByType) {
                    if (count(array_intersect($requiredTypes, array_keys($docsByType))) === $requiredCount) {
                        $completeMonths[] = $month;
                    }
                }

                if (empty($completeMonths)) {
                    continue;
                }

                $sourceMonth = max($completeMonths);
                $sourceDocs = $months[$sourceMonth];

                foreach ($duplicableTypes as $type) {
                    $source = $sourceDocs[$type] ?? null;
                    if ($source === null) {
                        continue;
                    }

                    for ($targetMonth = 1; $targetMonth <= 12; $targetMonth++) {
                        if (isset($months[$targetMonth][$type])) {
                            continue;
                        }

                        ClientDocument::create([
                            'client_id' => $clientId,
                            'user_id' => $source->user_id,
                            'document_type' => $type,
                            'title' => $source->title,
                            'file_path' => $source->file_path,
                            'file_name' => $source->file_name,
                            'file_extension' => $source->file_extension,
                            'file_size' => $source->file_size,
                            'year' => $year,
                            'month' => $targetMonth,
                        ]);

                        $months[$targetMonth][$type] = true;
                        $clientsProcessed[$clientId] = true;
                        $documentsCreated++;
                    }
                }
            }
        }

        return [
            'clients_processed' => count($clientsProcessed),
            'documents_created' => $documentsCreated,
        ];
    }

    /**
     * @return list<array{entry_name: string, rel_path: string, size: int, mtime: int}>
     */
    private function collectEntries(string $sourcePath): array
    {
        $entries = [];

        if (is_dir($sourcePath)) {
            $base = rtrim($sourcePath, DIRECTORY_SEPARATOR);
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $fileInfo) {
                if (!$fileInfo->isFile()) {
                    continue;
                }
                $full = $fileInfo->getPathname();
                $rel = ltrim(substr($full, strlen($base)), DIRECTORY_SEPARATOR);
                if ($this->isIgnoredPath($rel)) {
                    continue;
                }
                $entries[] = [
                    'entry_name' => $full,
                    'rel_path' => str_replace('\\', '/', $rel),
                    'size' => (int) $fileInfo->getSize(),
                    'mtime' => (int) $fileInfo->getMTime(),
                ];
            }
            return $entries;
        }

        $zip = new \ZipArchive();
        if ($zip->open($sourcePath) !== true) {
            throw new \RuntimeException("No se pudo abrir el archivo ZIP: {$sourcePath}");
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || str_ends_with($name, '/')) {
                continue;
            }
            if ($this->isIgnoredPath($name)) {
                continue;
            }
            $stat = $zip->statIndex($i);
            $entries[] = [
                'entry_name' => $name,
                'rel_path' => $name,
                'size' => is_array($stat) ? (int) ($stat['size'] ?? 0) : 0,
                'mtime' => is_array($stat) ? (int) ($stat['mtime'] ?? 0) : 0,
            ];
        }

        $zip->close();

        return $entries;
    }

    private function isIgnoredPath(string $path): bool
    {
        $norm = str_replace('\\', '/', $path);
        $base = basename($norm);
        $lower = strtolower($base);

        return str_contains($norm, '__MACOSX/')
            || str_starts_with($base, '._')
            || str_starts_with($base, '~$')
            || $lower === '.ds_store'
            || $lower === 'thumbs.db'
            || $lower === 'desktop.ini';
    }

    private function classifyDocument(string $subFolder, string $fileName, string $ext): ?string
    {
        $f = mb_strtolower($fileName);
        $f = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $f);

        if ($subFolder === 'CSF' || str_contains($f, 'csf') || str_contains($f, 'constancia')) {
            return 'constancia_fiscal';
        }
        if ($subFolder === 'OC' || str_contains($f, 'opinion') || str_contains($f, 'cumplimiento')) {
            return 'opinion_cumplimiento';
        }
        if ($subFolder === 'PP' || str_contains($f, 'padron')) {
            return 'padron_proveedores';
        }
        if ($subFolder === 'IO' || str_contains($f, 'ine') || str_contains($f, 'identificacion')) {
            return 'ine';
        }
        if (str_contains($f, 'bancari') || str_contains($f, 'caratula') || str_contains($f, 'clabe')) {
            return 'datos_bancarios';
        }
        if (str_contains($f, 'domicilio') || str_contains($f, 'cfe') || str_contains($f, 'agua')) {
            return 'comprobante_domicilio';
        }
        if (str_contains($f, 'membretada')) {
            return in_array($ext, ['doc', 'docx'], true) ? 'hoja_membretada_docx' : 'hoja_membretada';
        }
        if (str_contains($f, 'tarjeta') || str_contains($f, 'presentacion')) {
            return 'tarjeta_presentacion';
        }

        return null;
    }
}
