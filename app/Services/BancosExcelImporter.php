<?php

namespace App\Services;

use App\Constants\SatBancos;
use App\Models\Client;
use App\Models\MpTerminal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BancosExcelImporter
{
    private const INVALID_VALUES = ['#REF!', '#N/A', '#VALUE!', '#NAME?', '#DIV/0!'];

    /**
     * Columnas de hitos en la hoja Terminales de 722 Mercado Pago W.xlsx:
     * clave => [col_si, col_importe, col_fecha, premio_default]
     */
    private const TERMINAL_HITOS_COLS = [
        'base_100' => ['S', 'T', 'U', 150.00],
        'base_2000' => ['V', 'W', 'X', 200.00],
        'base_10000' => ['Y', 'Z', 'AA', 400.00],
        'nc_100' => ['AB', 'AC', 'AD', 100.00],
        'nc_2000' => ['AE', 'AF', 'AG', 550.00],
        'nc_10000' => ['AH', 'AI', 'AJ', 800.00],
        'nc_75000' => ['AK', 'AL', 'AM', 2000.00],
        'nc_200000' => ['AN', 'AO', 'AP', 2500.00],
        'nc_500000' => ['AQ', 'AR', 'AS', 4000.00],
    ];

    /**
     * Localiza la fuente de Excels (ZIP o carpeta extraída) en la raíz del proyecto.
     */
    public function resolveDefaultSource(): ?string
    {
        $candidates = [
            base_path('CINSDEI-20261211T164152Z-1-001.zip'),
            base_path('CINSDEI.zip'),
            base_path('CINSDEI'),
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        $zips = glob(base_path('CINSDEI-*.zip')) ?: [];
        if (!empty($zips)) {
            rsort($zips);
            return $zips[0];
        }

        return null;
    }

    /**
     * Importa todos los Excels bancarios y terminales desde un archivo ZIP o carpeta.
     *
     * @return array{clients_updated: int, clients_created: int, bank_entries: int, terminals_upserted: int, source: string}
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

        $clientsUpdated = 0;
        $clientsCreated = 0;
        $totalEntries = 0;
        $terminalsUpserted = 0;

        DB::transaction(function () use (
            $parsed,
            $user,
            &$clientsUpdated,
            &$clientsCreated,
            &$totalEntries,
            &$terminalsUpserted
        ): void {
            // Índice en memoria de clientes existentes por clave normalizada y nombre normalizado
            $existingClients = Client::all();
            $byClave = [];
            $byName = [];

            foreach ($existingClients as $c) {
                $cl = trim((string) ($c->clave ?? ''));
                if ($cl !== '' && preg_match('/^\d+$/', $cl)) {
                    $byClave[str_pad($cl, 4, '0', STR_PAD_LEFT)] = $c;
                }
                $norm = $this->normalizeName((string) $c->razon_social);
                if ($norm !== '' && !isset($byName[$norm])) {
                    $byName[$norm] = $c;
                }
            }

            // 1. Actualizar o crear TODOS los afiliados presentes en los Excel (incluso si aún no tienen cuentas)
            foreach ($parsed['clients'] as $clave => $clientData) {
                $entries = $clientData['bancos'];
                $nombre = $clientData['nombre'];

                if ($nombre === '' && empty($entries)) {
                    continue;
                }

                $client = $byClave[$clave] ?? null;

                if (!$client && $nombre !== '') {
                    $client = $byName[$this->normalizeName($nombre)] ?? null;
                }

                if ($client) {
                    $update = [
                        'clave' => $clave,
                    ];
                    if (trim((string) $client->razon_social) === '' && $nombre !== '') {
                        $update['razon_social'] = $nombre;
                    }
                    if (!empty($entries)) {
                        $update['bancos'] = $entries;
                    }
                    $client->update($update);
                    $byClave[$clave] = $client;
                    $clientsUpdated++;
                } elseif ($nombre !== '') {
                    $created = Client::create([
                        'user_id' => $user->id,
                        'clave' => $clave,
                        'tipo_persona' => 'fisica',
                        'razon_social' => $nombre,
                        'bancos' => !empty($entries) ? $entries : null,
                    ]);
                    $byClave[$clave] = $created;
                    $byName[$this->normalizeName($nombre)] = $created;
                    $clientsCreated++;
                }

                $totalEntries += count($entries);
            }

            // 2. Mapa actualizado de clientes por nombre normalizado para vincular terminales MP
            $clientByName = [];
            foreach (Client::select('id', 'razon_social')->get() as $c) {
                $norm = $this->normalizeName((string) $c->razon_social);
                if ($norm !== '') {
                    $clientByName[$norm] = $c->id;
                }
            }

            // 3. Upsert terminales Mercado Pago
            foreach ($parsed['terminals'] as $t) {
                $serie = $t['serie'];
                if ($serie === '') {
                    continue;
                }

                $clientId = $t['nombre'] !== ''
                    ? ($clientByName[$this->normalizeName($t['nombre'])] ?? null)
                    : null;

                MpTerminal::updateOrCreate(
                    ['serie' => $serie],
                    [
                        'client_id' => $clientId,
                        'folio' => $t['folio'] ?: null,
                        'fecha_recibida' => $t['fecha_recibida'],
                        'tramito' => $t['tramito'] ?: null,
                        'nombre' => $t['nombre'] ?: null,
                        'nombre_comercial' => $t['nombre_comercial'] ?: null,
                        'telefono' => $t['telefono'] ?: null,
                        'email' => $t['email'] ?: null,
                        'direccion' => $t['direccion'] ?: null,
                        'fecha_registro' => $t['fecha_registro'],
                        'observaciones' => $t['observaciones'] ?: null,
                        'cobros_unicos' => $t['cobros_unicos'],
                        'pago_corte_1' => $t['pago_corte_1'],
                        'pago_corte_2' => $t['pago_corte_2'],
                        'hitos' => $t['hitos'],
                    ]
                );
                $terminalsUpserted++;
            }
        });

        return [
            'clients_updated' => $clientsUpdated,
            'clients_created' => $clientsCreated,
            'bank_entries' => $totalEntries,
            'terminals_upserted' => $terminalsUpserted,
            'source' => $sourcePath,
        ];
    }

    /**
     * Parsea los archivos .xlsx desde un ZIP o carpeta sin escribir en BD.
     *
     * @return array{clients: array<string, array{nombre: string, bancos: list<array<string, mixed>>}>, terminals: list<array<string, mixed>>}
     */
    public function parseSource(string $sourcePath): array
    {
        $xlsxItems = $this->collectXlsxBlobs($sourcePath);
        ksort($xlsxItems);

        $codeMap = SatBancos::excelCodeMap();
        $clients = [];
        $nameCandidates = [];
        $terminals = [];
        $cortePagosBlob = null;

        foreach ($xlsxItems as $filename => $meta) {
            if (stripos($filename, '000 Corte Pagos') === 0) {
                $cortePagosBlob = $meta['binary'];
                continue;
            }
            if (str_starts_with($filename, '000 ')) {
                continue;
            }

            if (!preg_match('/^(\d{3})\s+(.+)\.xlsx$/i', $filename, $matches)) {
                continue;
            }

            $code = $matches[1];
            $fallbackName = strtoupper(trim($matches[2]));
            $bankName = $codeMap[$code] ?? $fallbackName;

            $tmpFile = tempnam(sys_get_temp_dir(), 'cinsdei_xlsx_');
            if ($tmpFile === false) {
                continue;
            }

            try {
                file_put_contents($tmpFile, $meta['binary']);
                $zip = new \ZipArchive();
                if ($zip->open($tmpFile) !== true) {
                    continue;
                }

                $ss = $this->readSharedStrings($zip);
                $sheets = $this->readSheetMap($zip);
                $sheetTargets = array_values($sheets);

                // Hoja 1: datos bancarios por afiliado
                if (isset($sheetTargets[0])) {
                    $rows = $this->readSheetRows($zip, $sheetTargets[0], $ss);
                    $this->extractBankSheet($rows, $code, $bankName, $meta['mtime'], $clients, $nameCandidates);
                }

                // Hoja extra Terminales en 722 Mercado Pago W.xlsx
                if ($code === '722' && isset($sheets['Terminales'])) {
                    $termRows = $this->readSheetRows($zip, $sheets['Terminales'], $ss);
                    $terminals = $this->extractTerminalesSheet($termRows);
                }

                $zip->close();
            } finally {
                @unlink($tmpFile);
            }
        }

        // Complementar fechas/importes capturados directamente en 000 Corte Pagos TDC y Creditos.xlsx
        if ($cortePagosBlob !== null) {
            $this->mergeCortePagosFallback($cortePagosBlob, $codeMap, $clients);
        }

        // Elegir el nombre más completo (y más reciente en empate) para cada clave
        foreach ($nameCandidates as $clave => $cands) {
            usort($cands, static function (array $a, array $b): int {
                // Preferir nombres completos (>= 2 palabras) sobre apodos de 1 palabra, luego más recientes
                $aWords = count(preg_split('/\s+/', $a['name']) ?: []);
                $bWords = count(preg_split('/\s+/', $b['name']) ?: []);
                $aFull = $aWords >= 2 ? 1 : 0;
                $bFull = $bWords >= 2 ? 1 : 0;
                if ($aFull !== $bFull) {
                    return $bFull <=> $aFull;
                }
                if ($a['mtime'] !== $b['mtime']) {
                    return $b['mtime'] <=> $a['mtime'];
                }
                return mb_strlen($b['name']) <=> mb_strlen($a['name']);
            });

            if (!isset($clients[$clave])) {
                $clients[$clave] = ['nombre' => $cands[0]['name'], 'bancos' => []];
            } else {
                $clients[$clave]['nombre'] = $cands[0]['name'];
            }
        }

        ksort($clients);

        return [
            'clients' => $clients,
            'terminals' => $terminals,
        ];
    }

    /**
     * @return array<string, array{binary: string, mtime: int}> basename => binary + mtime
     */
    private function collectXlsxBlobs(string $sourcePath): array
    {
        $blobs = [];

        if (is_dir($sourcePath)) {
            foreach (glob(rtrim($sourcePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.xlsx') ?: [] as $file) {
                $content = file_get_contents($file);
                if ($content !== false) {
                    $blobs[basename($file)] = [
                        'binary' => $content,
                        'mtime' => (int) (filemtime($file) ?: 0),
                    ];
                }
            }
            return $blobs;
        }

        $outer = new \ZipArchive();
        if ($outer->open($sourcePath) !== true) {
            throw new \RuntimeException("No se pudo abrir el archivo ZIP: {$sourcePath}");
        }

        for ($i = 0; $i < $outer->numFiles; $i++) {
            $entryName = $outer->getNameIndex($i);
            if ($entryName === false || !str_ends_with(strtolower($entryName), '.xlsx')) {
                continue;
            }
            $base = basename($entryName);
            if (str_starts_with($base, '~$') || str_starts_with($base, '.')) {
                continue;
            }
            $content = $outer->getFromIndex($i);
            if ($content !== false) {
                $stat = $outer->statIndex($i);
                $blobs[$base] = [
                    'binary' => $content,
                    'mtime' => is_array($stat) ? (int) ($stat['mtime'] ?? 0) : 0,
                ];
            }
        }

        $outer->close();

        return $blobs;
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, array{nombre: string, bancos: list<array<string, mixed>>}> $clients
     * @param array<string, list<array{name: string, mtime: int}>> $nameCandidates
     */
    private function extractBankSheet(
        array $rows,
        string $bankCode,
        string $bankName,
        int $mtime,
        array &$clients,
        array &$nameCandidates
    ): void {
        if (count($rows) <= 3) {
            return;
        }

        $h1Sorted = [];
        foreach ($rows[1] ?? [] as $col => $val) {
            $h1Sorted[$this->colToNum($col)] = $val;
        }
        ksort($h1Sorted);

        $h2Sorted = [];
        foreach ($rows[2] ?? [] as $col => $val) {
            $h2Sorted[$this->colToNum($col)] = $val;
        }
        ksort($h2Sorted);

        $h3 = $rows[3] ?? [];

        foreach ($rows as $rowNum => $rowVals) {
            if ($rowNum <= 3) {
                continue;
            }

            $claveRaw = trim((string) ($rowVals['A'] ?? ''));
            if ($claveRaw === '' || !preg_match('/^\d+$/', $claveRaw)) {
                continue;
            }

            $clave = str_pad($claveRaw, 4, '0', STR_PAD_LEFT);
            if ($clave === '0000') {
                continue;
            }

            $nombre = trim((string) preg_replace('/\s+/', ' ', (string) ($rowVals['B'] ?? '')));
            if ($nombre === '0') {
                $nombre = '';
            }

            if ($nombre !== '') {
                $nameCandidates[$clave][] = ['name' => $nombre, 'mtime' => $mtime];
                if (!isset($clients[$clave])) {
                    $clients[$clave] = ['nombre' => $nombre, 'bancos' => []];
                }
            }

            $nominaAsignada = trim((string) ($rowVals['C'] ?? ''));
            if ($nominaAsignada === '0' || in_array($nominaAsignada, self::INVALID_VALUES, true)) {
                $nominaAsignada = '';
            }

            $online = [];
            $movil = [
                'usuario' => [],
                'password' => [],
                'nip' => [],
                'token' => [],
            ];
            $products = [];

            foreach ($rowVals as $col => $val) {
                if ($col === 'A' || $col === 'B' || $col === 'C') {
                    continue;
                }
                if (in_array($val, self::INVALID_VALUES, true)) {
                    continue;
                }

                $sec1 = $this->resolveHeader($h1Sorted, $col);
                if ($sec1 === '' || stripos($sec1, 'Quincena') !== false || stripos($sec1, 'Compensaci') !== false) {
                    continue;
                }

                $sec2 = $this->resolveHeader($h2Sorted, $col);
                $sub3 = $h3[$col] ?? '';
                $cat = $this->classifySection($sec1);

                if ($cat === 'other') {
                    continue;
                }

                // Credenciales Banca en Línea
                if ($cat === 'online') {
                    if ($val === '0') {
                        continue;
                    }
                    $label = $this->onlineFieldKey($sec2, $sub3);
                    if ($label !== '') {
                        $online[$label] = $val;
                    }
                    continue;
                }

                // Credenciales App Móvil
                if ($cat === 'movil') {
                    if ($val === '0') {
                        continue;
                    }
                    $this->assignMovilField($movil, $sec2, $sub3, $val);
                    continue;
                }

                // Productos: débito, inversión, TDC, crédito o terminal
                if (!isset($products[$sec1])) {
                    $products[$sec1] = $this->emptyProduct($bankCode, $bankName, $sec1, $cat);
                }

                // ID Credito autogenerado por fórmula no activa el producto por sí solo
                if (stripos($sub3, 'ID Credito') !== false) {
                    if ($val !== '0') {
                        $products[$sec1]['id_credito'] = $val;
                    }
                    continue;
                }

                if ($val === '0') {
                    continue;
                }

                $products[$sec1]['_has_data'] = true;
                $this->assignProductField($products[$sec1], $cat, $sec2, $sub3, $val);
            }

            $movilUser = implode(' / ', $movil['usuario']);
            $movilPass = implode(' / ', $movil['password']);
            $movilNip = implode(' / ', $movil['nip']);
            $movilToken = implode(' / ', $movil['token']);

            $defaultUser = $movilUser !== '' ? $movilUser : ($online['usuario'] ?? $online['cliente'] ?? '');
            $defaultPass = $movilPass !== '' ? $movilPass : ($online['acceso'] ?? '');

            $entries = [];
            foreach ($products as $prod) {
                if (!$prod['_has_data']) {
                    continue;
                }
                unset($prod['_has_data']);

                $isEmpresarial = stripos($prod['producto'], 'Empresarial') !== false;
                $prod['usuario'] = $isEmpresarial
                    ? ($online['usuario'] ?? $movilUser)
                    : $defaultUser;
                $prod['password'] = $isEmpresarial
                    ? ($online['acceso'] ?? $movilPass)
                    : $defaultPass;
                $prod['nip_app'] = $movilNip;
                $prod['token_app'] = $movilToken;
                if (!empty($online)) {
                    $prod['banca_linea'] = $online;
                }
                if ($nominaAsignada !== '' && stripos($prod['producto'], 'Nomina') !== false) {
                    $prod['observaciones'] = trim($prod['observaciones'] . ($prod['observaciones'] !== '' ? ' | ' : '') . "Nómina: {$nominaAsignada}");
                }

                if ($prod['cuenta_clabe'] === '' && $prod['numero_cuenta'] !== '') {
                    $prod['cuenta_clabe'] = $prod['numero_cuenta'];
                }

                if (in_array($prod['categoria'], ['tdc', 'credito'], true)) {
                    $prod['tiene_tdc'] = true;
                }

                $entries[] = $this->cleanProductPayload($prod);
            }

            // Si solo tiene credenciales (app o en línea) o nota de nómina sin cuentas abiertas aún, conservar registro
            if (empty($entries) && ($defaultUser !== '' || $defaultPass !== '' || $movilNip !== '' || $movilToken !== '' || !empty($online) || $nominaAsignada !== '')) {
                $acc = $this->emptyProduct($bankCode, $bankName, 'Acceso Bancario', 'acceso');
                unset($acc['_has_data']);
                $acc['usuario'] = $defaultUser;
                $acc['password'] = $defaultPass;
                $acc['nip_app'] = $movilNip;
                $acc['token_app'] = $movilToken;
                if (!empty($online)) {
                    $acc['banca_linea'] = $online;
                }
                if ($nominaAsignada !== '') {
                    $acc['observaciones'] = "Nómina: {$nominaAsignada}";
                }
                $entries[] = $this->cleanProductPayload($acc);
            }

            if (empty($entries)) {
                continue;
            }

            if (!isset($clients[$clave])) {
                $clients[$clave] = ['nombre' => $nombre, 'bancos' => []];
            }

            $clients[$clave]['bancos'] = array_merge($clients[$clave]['bancos'], $entries);
        }
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @return list<array<string, mixed>>
     */
    private function extractTerminalesSheet(array $rows): array
    {
        $result = [];

        foreach ($rows as $rowNum => $v) {
            if ($rowNum < 5) {
                continue;
            }

            $serie = trim((string) ($v['B'] ?? ''));
            if ($serie === '' || $serie === '0') {
                continue;
            }

            $hitos = [];
            foreach (self::TERMINAL_HITOS_COLS as $key => [$colSi, $colImp, $colFecha, $premioDefault]) {
                $si = trim((string) ($v[$colSi] ?? ''));
                $imp = $this->parseFloat($v[$colImp] ?? null);
                $fecha = $this->parseDate($v[$colFecha] ?? null);
                $cumplido = mb_strtolower($si) === 'sí' || mb_strtolower($si) === 'si' || ($imp !== null && $imp > 0) || $fecha !== null;

                $hitos[$key] = [
                    'cumplido' => $cumplido,
                    'importe' => $cumplido ? ($imp !== null && $imp > 0 ? $imp : $premioDefault) : 0.0,
                    'fecha' => $fecha,
                ];
            }

            $result[] = [
                'folio' => trim((string) ($v['A'] ?? '')),
                'serie' => $serie,
                'fecha_recibida' => $this->parseDate($v['C'] ?? null),
                'tramito' => trim((string) ($v['D'] ?? '')),
                'nombre' => trim((string) ($v['E'] ?? '')),
                'nombre_comercial' => trim((string) ($v['F'] ?? '')),
                'telefono' => trim((string) ($v['G'] ?? '')),
                'email' => trim((string) ($v['H'] ?? '')),
                'direccion' => trim((string) ($v['I'] ?? '')),
                'fecha_registro' => $this->parseDate($v['J'] ?? null),
                'observaciones' => trim((string) ($v['K'] ?? '')),
                'cobros_unicos' => (int) ($this->parseFloat($v['L'] ?? null) ?? 0),
                'pago_corte_1' => $this->parseFloat($v['N'] ?? null) ?? 0.0,
                'pago_corte_2' => $this->parseFloat($v['O'] ?? null) ?? 0.0,
                'hitos' => $hitos,
            ];
        }

        return $result;
    }

    private function classifySection(string $sec1): string
    {
        $s = mb_strtolower($sec1);

        // Solo "Aplicación en Línea" es acceso web; "Cuenta Nomina Abierta en Linea Empresarial" es cuenta de depósito
        if ((str_contains($s, 'aplicación') || str_contains($s, 'aplicacion')) && (str_contains($s, 'línea') || str_contains($s, 'linea'))) {
            return 'online';
        }
        if (str_contains($s, 'movil') || str_contains($s, 'móvil')) {
            return 'movil';
        }
        if (str_contains($s, 'terminal')) {
            return 'terminal';
        }
        if (str_contains($s, 'tarjeta') || str_contains($s, 'tdc')) {
            return 'tdc';
        }
        if (
            str_contains($s, 'credito') ||
            str_contains($s, 'crédito') ||
            str_contains($s, 'prestamo') ||
            str_contains($s, 'préstamo') ||
            str_contains($s, 'presta prenda') ||
            str_contains($s, 'paga despues') ||
            str_contains($s, 'link de pago')
        ) {
            return 'credito';
        }
        if (
            str_contains($s, 'cuenta') ||
            str_contains($s, 'inversión') ||
            str_contains($s, 'inversion') ||
            str_contains($s, 'guardadito') ||
            str_contains($s, 'telefonia') ||
            str_contains($s, 'telefonía')
        ) {
            return 'debito';
        }

        return 'other';
    }

    private function emptyProduct(string $bankCode, string $bankName, string $producto, string $categoria): array
    {
        return [
            '_has_data' => false,
            'banco' => $bankName,
            'codigo_banco' => $bankCode,
            'producto' => $producto,
            'categoria' => $categoria,
            'abierta' => false,
            'cuenta_clabe' => '',
            'numero_cuenta' => '',
            'cliente_banco' => '',
            'sucursal' => '',
            'fecha_apertura' => '',
            'id_credito' => '',
            'usuario' => '',
            'password' => '',
            'nip_app' => '',
            'token_app' => '',
            'banca_linea' => [],
            'tarjeta_fisica' => [
                'numero' => '',
                'vigencia' => '',
                'cvv' => '',
                'nip' => '',
                'cc' => '',
            ],
            'tarjeta_digital' => [
                'numero' => '',
                'vigencia' => '',
                'cvv' => '',
                'nip' => '',
            ],
            'saldo' => null,
            'fecha_saldo' => '',
            'tiene_tdc' => in_array($categoria, ['tdc', 'credito'], true),
            'fecha_corte' => null,
            'fecha_corte_exacta' => '',
            'fecha_pago' => null,
            'fecha_pago_exacta' => '',
            'limite' => null,
            'disponible' => null,
            'adeudo_pago' => null,
            'pago_minimo' => null,
            'observaciones' => '',
        ];
    }

    private function assignMovilField(array &$movil, string $sec2, string $sub3, string $val): void
    {
        $h = mb_strtolower(trim($sec2 . ' ' . $sub3));

        if (str_contains($h, 'usuario')) {
            $bucket = 'usuario';
        } elseif (str_contains($h, 'token') || str_contains($h, 'codigo de seguridad') || str_contains($h, 'código de seguridad')) {
            $bucket = 'token';
        } elseif (str_contains($h, 'nip')) {
            $bucket = 'nip';
        } else {
            // Contraseña / clave / cualquier credencial móvil adicional sin sobreescribir NIP
            $bucket = 'password';
        }

        if (!in_array($val, $movil[$bucket], true)) {
            $movil[$bucket][] = $val;
        }
    }

    /**
     * Recupera fechas/importes capturados manualmente en 000 Corte Pagos TDC y Creditos.xlsx
     * cuando faltan en el archivo individual del banco.
     *
     * @param array<string, string> $codeMap
     * @param array<string, array{nombre: string, bancos: list<array<string, mixed>>}> $clients
     */
    private function mergeCortePagosFallback(string $binary, array $codeMap, array &$clients): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'cinsdei_cp_');
        if ($tmpFile === false) {
            return;
        }

        try {
            file_put_contents($tmpFile, $binary);
            $zip = new \ZipArchive();
            if ($zip->open($tmpFile) !== true) {
                return;
            }

            $ss = $this->readSharedStrings($zip);
            $sheets = $this->readSheetMap($zip);
            $target = $sheets['TDC'] ?? null;
            if ($target === null) {
                $zip->close();
                return;
            }

            $rows = $this->readSheetRows($zip, $target, $ss);
            $zip->close();

            foreach ($rows as $rowNum => $v) {
                if ($rowNum < 5) {
                    continue;
                }
                $claveRaw = trim((string) ($v['A'] ?? ''));
                $bankLabel = trim((string) ($v['V'] ?? ''));
                if ($claveRaw === '' || !preg_match('/^\d+$/', $claveRaw) || $bankLabel === '') {
                    continue;
                }

                $corteRaw = (string) ($v['P'] ?? '');
                $pagoRaw = (string) ($v['Q'] ?? '');
                $limite = $this->parseFloat($v['R'] ?? null);
                $disponible = $this->parseFloat($v['S'] ?? null);
                $adeudo = $this->parseFloat($v['T'] ?? null);
                $minimo = $this->parseFloat($v['U'] ?? null);

                $hasAny = ($corteRaw !== '' && !in_array($corteRaw, self::INVALID_VALUES, true))
                    || ($pagoRaw !== '' && !in_array($pagoRaw, self::INVALID_VALUES, true))
                    || ($limite !== null && $limite != 0.0)
                    || ($disponible !== null && $disponible != 0.0)
                    || ($adeudo !== null && $adeudo != 0.0)
                    || ($minimo !== null && $minimo != 0.0);

                if (!$hasAny) {
                    continue;
                }

                $clave = str_pad($claveRaw, 4, '0', STR_PAD_LEFT);
                if (!isset($clients[$clave])) {
                    continue;
                }

                $code = preg_match('/^(\d{3})/', $bankLabel, $m) ? $m[1] : '';
                $bankName = $code !== '' ? ($codeMap[$code] ?? strtoupper($bankLabel)) : strtoupper($bankLabel);

                // Buscar TDC o crédito del mismo banco en el afiliado y rellenar solo campos faltantes
                $matchedIdx = null;
                foreach ($clients[$clave]['bancos'] as $idx => $entry) {
                    if ($entry['banco'] === $bankName && in_array($entry['categoria'], ['tdc', 'credito'], true)) {
                        $matchedIdx = $idx;
                        break;
                    }
                }

                if ($matchedIdx === null) {
                    $newTdc = $this->emptyProduct($code !== '' ? $code : '999', $bankName, 'Tarjeta de Credito', 'tdc');
                    unset($newTdc['_has_data']);
                    $newTdc['abierta'] = true;
                    $newTdc['tiene_tdc'] = true;
                    $clients[$clave]['bancos'][] = $this->cleanProductPayload($newTdc);
                    $matchedIdx = count($clients[$clave]['bancos']) - 1;
                }

                $entry = &$clients[$clave]['bancos'][$matchedIdx];
                if ($entry['fecha_corte'] === null && $corteRaw !== '' && !in_array($corteRaw, self::INVALID_VALUES, true)) {
                    $entry['fecha_corte'] = $this->parseDayOfMonth($corteRaw);
                    $entry['fecha_corte_exacta'] = $this->parseDate($corteRaw) ?? $corteRaw;
                }
                if ($entry['fecha_pago'] === null && $pagoRaw !== '' && !in_array($pagoRaw, self::INVALID_VALUES, true)) {
                    $entry['fecha_pago'] = $this->parseDayOfMonth($pagoRaw);
                    $entry['fecha_pago_exacta'] = $this->parseDate($pagoRaw) ?? $pagoRaw;
                }
                if ($entry['limite'] === null && $limite !== null && $limite != 0.0) {
                    $entry['limite'] = $limite;
                }
                if ($entry['disponible'] === null && $disponible !== null && $disponible != 0.0) {
                    $entry['disponible'] = $disponible;
                }
                if ($entry['adeudo_pago'] === null && $adeudo !== null && $adeudo != 0.0) {
                    $entry['adeudo_pago'] = $adeudo;
                }
                if ($entry['pago_minimo'] === null && $minimo !== null && $minimo != 0.0) {
                    $entry['pago_minimo'] = $minimo;
                }
                unset($entry);
            }
        } finally {
            @unlink($tmpFile);
        }
    }

    private function onlineFieldKey(string $sec2, string $sub3): string
    {
        $s2 = mb_strtolower(trim($sec2));
        $s3 = mb_strtolower(trim($sub3));

        if (str_contains($s2, 'tas')) {
            return 'tas_' . preg_replace('/[^a-z0-9]+/', '_', $s3 ?: 'dato');
        }
        if (str_contains($s2, 'token administrador')) {
            return 'token_admin_' . preg_replace('/[^a-z0-9]+/', '_', $s3 ?: 'dato');
        }
        if (str_contains($s2, 'token operador')) {
            return 'token_operador_' . preg_replace('/[^a-z0-9]+/', '_', $s3 ?: 'dato');
        }

        $key = $s3 !== '' ? $s3 : $s2;
        $key = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $key);

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', $key), '_');
    }

    private function assignProductField(array &$prod, string $cat, string $sec2, string $sub3, string $val): void
    {
        $s2 = mb_strtolower(trim($sec2));
        $s3 = mb_strtolower(trim($sub3));

        // Terminal Point de Mercado Pago
        if ($cat === 'terminal') {
            if (str_contains($s3, 'serie')) {
                $prod['numero_cuenta'] = $val;
                $prod['cuenta_clabe'] = $val;
                $prod['abierta'] = true;
            } else {
                $prod['observaciones'] = trim($prod['observaciones'] . ' ' . $val);
            }
            return;
        }

        // Tarjeta Física
        if (str_contains($s2, 'fisica') || str_contains($s2, 'física')) {
            if (str_contains($s3, 'número') || str_contains($s3, 'numero')) {
                $prod['tarjeta_fisica']['numero'] = $val;
            } elseif (str_contains($s3, 'vigencia')) {
                $prod['tarjeta_fisica']['vigencia'] = $val;
            } elseif (str_contains($s3, 'cvv')) {
                $prod['tarjeta_fisica']['cvv'] = $val;
            } elseif (str_contains($s3, 'nip')) {
                $prod['tarjeta_fisica']['nip'] = $val;
            } elseif ($s3 === 'cc') {
                $prod['tarjeta_fisica']['cc'] = $val;
            }
            return;
        }

        // Tarjeta Digital
        if (str_contains($s2, 'digital')) {
            if (str_contains($s3, 'número') || str_contains($s3, 'numero')) {
                $prod['tarjeta_digital']['numero'] = $val;
            } elseif (str_contains($s3, 'vigencia')) {
                $prod['tarjeta_digital']['vigencia'] = $val;
            } elseif (str_contains($s3, 'cvv')) {
                $prod['tarjeta_digital']['cvv'] = $val;
            } elseif (str_contains($s3, 'nip')) {
                $prod['tarjeta_digital']['nip'] = $val;
            }
            return;
        }

        // Fechas de Corte y Pago (TDC / Créditos)
        if (str_contains($s2, 'fecha')) {
            if (str_contains($s3, 'corte')) {
                $prod['fecha_corte'] = $this->parseDayOfMonth($val);
                $prod['fecha_corte_exacta'] = $this->parseDate($val) ?? $val;
            } elseif (str_contains($s3, 'pago')) {
                $prod['fecha_pago'] = $this->parseDayOfMonth($val);
                $prod['fecha_pago_exacta'] = $this->parseDate($val) ?? $val;
            }
            return;
        }

        // Importes (TDC / Créditos)
        if (str_contains($s2, 'importe')) {
            $num = $this->parseFloat($val);
            if (str_contains($s3, 'limite') || str_contains($s3, 'límite')) {
                $prod['limite'] = $num;
            } elseif (str_contains($s3, 'disponible')) {
                $prod['disponible'] = $num;
            } elseif (str_contains($s3, 'minimo') || str_contains($s3, 'mínimo')) {
                $prod['pago_minimo'] = $num;
            } elseif (str_contains($s3, 'pago')) {
                $prod['adeudo_pago'] = $num;
            } elseif ($val !== '') {
                $prod['observaciones'] = trim($prod['observaciones'] . ' ' . $val);
            }
            return;
        }

        // Saldo (cuentas de débito / inversión)
        if (str_contains($s2, 'saldo')) {
            if (str_contains($s3, 'abierta')) {
                $prod['abierta'] = $this->isTruthySi($val);
            } elseif (str_contains($s3, 'importe')) {
                $prod['saldo'] = $this->parseFloat($val);
            } elseif (str_contains($s3, 'fecha')) {
                $prod['fecha_saldo'] = $this->parseDate($val) ?? $val;
            }
            return;
        }

        // Datos Generales
        if ($s3 === 'abierta' || $s3 === 'sí' || $s3 === 'si') {
            $prod['abierta'] = $this->isTruthySi($val);
        } elseif (str_contains($s3, 'clabe')) {
            $prod['cuenta_clabe'] = $val;
        } elseif (str_contains($s3, 'cuenta')) {
            $prod['numero_cuenta'] = $val;
        } elseif (str_contains($s3, 'cliente')) {
            $prod['cliente_banco'] = $val;
        } elseif (str_contains($s3, 'sucursal')) {
            $prod['sucursal'] = $val;
        } elseif (str_contains($s3, 'apertura')) {
            $prod['fecha_apertura'] = $this->parseDate($val) ?? $val;
        } elseif ($s3 !== '') {
            $prod['observaciones'] = trim($prod['observaciones'] . ($prod['observaciones'] !== '' ? ' | ' : '') . "{$sub3}: {$val}");
        }
    }

    private function cleanProductPayload(array $prod): array
    {
        $prod['cuenta_clabe'] = substr((string) $prod['cuenta_clabe'], 0, 30);
        $prod['usuario'] = substr((string) $prod['usuario'], 0, 100);
        $prod['password'] = substr((string) $prod['password'], 0, 255);

        if (empty(array_filter($prod['tarjeta_fisica']))) {
            $prod['tarjeta_fisica'] = null;
        }
        if (empty(array_filter($prod['tarjeta_digital']))) {
            $prod['tarjeta_digital'] = null;
        }
        if (empty($prod['banca_linea'])) {
            $prod['banca_linea'] = null;
        }

        return $prod;
    }

    private function isTruthySi(string $val): bool
    {
        $v = mb_strtolower(trim($val));
        return in_array($v, ['sí', 'si', 's', '1', 'true', 'x'], true);
    }

    private function parseFloat(?string $val): ?float
    {
        if ($val === null) {
            return null;
        }
        $clean = str_replace([',', '$', ' '], '', trim($val));
        if ($clean === '' || !is_numeric($clean)) {
            return null;
        }
        return round((float) $clean, 2);
    }

    private function parseDate(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $val = trim($val);
        if ($val === '') {
            return null;
        }

        if (is_numeric($val)) {
            $num = (float) $val;
            if ($num >= 30000 && $num <= 80000) {
                $timestamp = (int) round(($num - 25569) * 86400);
                return gmdate('Y-m-d', $timestamp);
            }
            return null;
        }

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{2,4})$/', $val, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if ($year < 100) {
                $year += 2000;
            }
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
            return $val;
        }

        return null;
    }

    private function parseDayOfMonth(string $val): ?int
    {
        $date = $this->parseDate($val);
        if ($date !== null) {
            return (int) substr($date, 8, 2);
        }

        $val = trim($val);
        if ($val !== '' && is_numeric($val)) {
            $num = (float) $val;
            if ($num >= 1 && $num <= 31 && floor($num) === $num) {
                return (int) $num;
            }
        }

        return null;
    }

    private function normalizeName(string $name): string
    {
        $n = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $name)));
        return str_replace(['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'u', 'n'], $n);
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(\ZipArchive $zip): array
    {
        $ss = [];
        if ($zip->locateName('xl/sharedStrings.xml') === false) {
            return $ss;
        }

        $xml = simplexml_load_string((string) $zip->getFromName('xl/sharedStrings.xml'));
        if ($xml === false) {
            return $ss;
        }

        foreach ($xml->si as $si) {
            $text = '';
            if (isset($si->t)) {
                $text = (string) $si->t;
            } elseif (isset($si->r)) {
                foreach ($si->r as $r) {
                    $text .= (string) $r->t;
                }
            }
            $ss[] = $text;
        }

        return $ss;
    }

    /**
     * @return array<string, string>
     */
    private function readSheetMap(\ZipArchive $zip): array
    {
        $wbRaw = $zip->getFromName('xl/workbook.xml');
        $relsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wbRaw === false || $relsRaw === false) {
            return [];
        }

        $wb = simplexml_load_string($wbRaw);
        $rels = simplexml_load_string($relsRaw);
        if ($wb === false || $rels === false) {
            return [];
        }

        $relMap = [];
        foreach ($rels->Relationship as $rel) {
            $relMap[(string) $rel['Id']] = (string) $rel['Target'];
        }

        $sheets = [];
        foreach ($wb->sheets->sheet as $s) {
            $name = (string) $s['name'];
            $attrs = $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rId = $attrs ? (string) $attrs['id'] : '';
            if ($rId !== '' && isset($relMap[$rId])) {
                $target = ltrim($relMap[$rId], '/');
                $sheets[$name] = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
            }
        }

        return $sheets;
    }

    /**
     * @param list<string> $ss
     * @return array<int, array<string, string>>
     */
    private function readSheetRows(\ZipArchive $zip, string $target, array $ss): array
    {
        $content = $zip->getFromName($target);
        if ($content === false) {
            return [];
        }

        $xml = simplexml_load_string($content);
        if ($xml === false || !isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rNum = (int) $row['r'];
            $vals = [];
            foreach ($row->c as $c) {
                $col = preg_replace('/[0-9]+/', '', (string) $c['r']);
                if ($col === null || $col === '') {
                    continue;
                }
                $t = (string) $c['t'];
                if ($t === 'inlineStr' && isset($c->is)) {
                    $v = '';
                    if (isset($c->is->t)) {
                        $v = (string) $c->is->t;
                    } elseif (isset($c->is->r)) {
                        foreach ($c->is->r as $r) {
                            $v .= (string) $r->t;
                        }
                    }
                } else {
                    $v = isset($c->v) ? (string) $c->v : '';
                    if ($t === 's' && $v !== '') {
                        $v = $ss[(int) $v] ?? '';
                    }
                }
                $v = trim((string) preg_replace('/\s+/', ' ', $v));
                if ($v !== '') {
                    $vals[$col] = $v;
                }
            }
            if (!empty($vals)) {
                $rows[$rNum] = $vals;
            }
        }

        return $rows;
    }

    private function colToNum(string $col): int
    {
        $n = 0;
        $len = strlen($col);
        for ($i = 0; $i < $len; $i++) {
            $n = $n * 26 + (ord($col[$i]) - 64);
        }
        return $n;
    }

    /**
     * @param array<int, string> $sortedMap
     */
    private function resolveHeader(array $sortedMap, string $col): string
    {
        $n = $this->colToNum($col);
        $res = '';
        foreach ($sortedMap as $k => $v) {
            if ($k <= $n) {
                $res = $v;
            } else {
                break;
            }
        }
        return $res;
    }
}
