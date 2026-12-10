<?php

use App\Models\Client;
use App\Models\ClientComment;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BANK_MAP = [
        '2' => 'BANAMEX',
        '6' => 'BANCOMEXT',
        '12' => 'BBVA MEXICO',
        '14' => 'SANTANDER',
        '15' => 'OPENBANK',
        '21' => 'HSBC',
        '30' => 'BANBAJIO',
        '36' => 'INBURSA',
        '42' => 'MIFEL',
        '44' => 'SCOTIABANK',
        '58' => 'BANREGIO',
        '59' => 'INVEX',
        '60' => 'BANSI',
        '62' => 'AFIRME',
        '72' => 'BANORTE',
        '103' => 'AMERICAN EXPRESS',
        '110' => 'JP MORGAN',
        '112' => 'BMONEX',
        '113' => 'VE POR MAS',
        '116' => 'ING',
        '124' => 'DEUTSCHE',
        '127' => 'AZTECA',
        '129' => 'BARCLAYS',
        '132' => 'MULTIVA',
        '133' => 'ACTINVER',
        '135' => 'NAFIN',
        '136' => 'INTERCAM BANCO',
        '137' => 'BANCOPPEL',
        '140' => 'CONSUBANCO',
        '145' => 'BBASE',
        '146' => 'UALA',
        '147' => 'DIDI',
        '148' => 'PAGATODO',
        '149' => 'VEXI',
        '150' => 'PLATA',
        '151' => 'REVOLUT',
        '152' => 'C&A',
        '153' => 'TELCEL / ATT / MOVISTAR',
        '154' => 'TALA',
        '155' => 'MEXDIN',
        '156' => 'MEXICASH',
        '157' => 'STORI',
        '158' => 'HEY BANCO',
        '638' => 'NU MEXICO',
        '661' => 'KLAR',
        '670' => 'LIBERTAD',
        '722' => 'MERCADO PAGO',
        '728' => 'SPIN BY OXXO',
        'BANKAOOL' => 'BANKAOOL',
    ];

    public function up(): void
    {
        // Permitir RFC nulo para afiliados del padrón que aún no tienen RFC capturado
        Schema::table('clients', function (Blueprint $table) {
            $table->string('rfc', 13)->nullable()->change();
        });

        $excelPath = base_path('Beneficiarios de Programas Sociales.xlsx');
        if (!file_exists($excelPath)) {
            return;
        }

        $zip = new \ZipArchive();
        if ($zip->open($excelPath) !== true) {
            return;
        }

        $user = User::first() ?? User::firstOrCreate(
            ['email' => 'admin@cinsdei.com'],
            [
                'name' => 'Administrador CINSDEI',
                'rol' => User::ROL_ADMIN,
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        $sharedStrings = $this->readSharedStrings($zip);
        $sheets = $this->readSheetMap($zip);

        if (!isset($sheets['Beneficiarios'])) {
            $zip->close();
            return;
        }

        // 1. Leer todas las hojas de bancos y agrupar por clave (Sec: 0001..0070)
        $bankDataByClave = $this->extractBankData($zip, $sheets, $sharedStrings);

        // 2. Leer hoja Beneficiarios e importar/actualizar afiliados
        $benefRows = $this->readSheetRows($zip, $sheets['Beneficiarios'], $sharedStrings);
        $zip->close();

        foreach ($benefRows as $rowNum => $v) {
            if ($rowNum <= 2) {
                continue;
            }

            $razonSocial = trim(
                ($v['I'] ?? '')
                ?: ($v['J'] ?? '')
                ?: trim(($v['D'] ?? '') . ' ' . ($v['E'] ?? '') . ' ' . ($v['F'] ?? '') . ' ' . ($v['G'] ?? ''))
            );

            if ($razonSocial === '') {
                continue;
            }

            $claveRaw = trim((string) ($v['B'] ?? ''));
            $clave = $claveRaw !== '' ? str_pad($claveRaw, 4, '0', STR_PAD_LEFT) : null;

            $rfcRaw = strtoupper(preg_replace('/\s+/', '', (string) ($v['L'] ?? '')));
            $rfc = ($rfcRaw !== '' && strlen($rfcRaw) <= 13) ? $rfcRaw : null;

            $curpRaw = strtoupper(preg_replace('/\s+/', '', (string) ($v['K'] ?? '')));
            $curp = ($curpRaw !== '' && strlen($curpRaw) <= 20) ? $curpRaw : null;

            $cpRaw = preg_replace('/\D/', '', (string) ($v['S'] ?? ''));
            $cp = $cpRaw !== '' ? str_pad(substr($cpRaw, 0, 5), 5, '0', STR_PAD_LEFT) : null;

            $telefono = trim((string) ($v['Y'] ?? '')) ?: null;
            $email1 = trim((string) ($v['Z'] ?? '')) ?: null;
            $remite = trim((string) ($v['C'] ?? ''));
            $equipo = trim((string) ($v['X'] ?? ''));

            // Construir contactos (afiliado + beneficiario de referencia)
            $contactos = [];
            if ($telefono || $email1) {
                $puesto = 'Afiliado';
                if ($remite !== '') {
                    $puesto .= " (Remite: {$remite})";
                }
                $contactos[] = [
                    'nombre' => $razonSocial,
                    'puesto' => $puesto,
                    'telefono' => $telefono ?? '',
                    'whatsapp' => $telefono ?? '',
                    'email' => $email1 ?? '',
                ];
            }

            $benNombre = trim((string) ($v['U'] ?? ''));
            if ($benNombre !== '') {
                $benRfc = strtoupper(trim((string) ($v['V'] ?? '')));
                $benRel = trim((string) ($v['W'] ?? ''));
                $benPuesto = 'Beneficiario';
                if ($benRel !== '') {
                    $benPuesto .= " ({$benRel})";
                }
                if ($benRfc !== '') {
                    $benPuesto .= " - RFC: {$benRfc}";
                }
                $contactos[] = [
                    'nombre' => $benNombre,
                    'puesto' => $benPuesto,
                    'telefono' => '',
                    'whatsapp' => '',
                    'email' => '',
                ];
            }

            $bankBundle = $clave ? ($bankDataByClave[$clave] ?? ['bancos' => [], 'notas' => []]) : ['bancos' => [], 'notas' => []];

            // Buscar registro existente por clave o RFC para actualizar sin duplicar
            $existing = null;
            if ($clave) {
                $existing = Client::where('clave', $clave)->first();
            }
            if (!$existing && $rfc) {
                $existing = Client::where('rfc', $rfc)->first();
            }

            $payload = [
                'user_id' => $existing->user_id ?? $user->id,
                'clave' => $clave,
                'tipo_persona' => ($rfc && strlen($rfc) === 12) ? 'moral' : 'fisica',
                'razon_social' => $razonSocial,
                'rfc' => $rfc ?? $existing?->rfc,
                'curp' => $curp ?? $existing?->curp,
                'calle' => trim((string) ($v['M'] ?? '')) ?: $existing?->calle,
                'numero_ext' => trim((string) ($v['N'] ?? '')) ?: $existing?->numero_ext,
                'numero_int' => trim((string) ($v['O'] ?? '')) ?: $existing?->numero_int,
                'colonia' => trim((string) ($v['P'] ?? '')) ?: $existing?->colonia,
                'municipio' => trim((string) ($v['Q'] ?? '')) ?: $existing?->municipio,
                'estado' => trim((string) ($v['R'] ?? '')) ?: $existing?->estado,
                'cp' => $cp ?? $existing?->cp,
                'telefono' => $telefono ?? $existing?->telefono,
                'email' => $email1 ?? $existing?->email,
                'contactos' => !empty($contactos) ? $contactos : $existing?->contactos,
                'bancos' => !empty($bankBundle['bancos']) ? $bankBundle['bancos'] : $existing?->bancos,
            ];

            // Evitar colisión de RFC si otro registro ya lo tiene
            if (!empty($payload['rfc'])) {
                $conflict = Client::where('rfc', $payload['rfc'])
                    ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->exists();
                if ($conflict) {
                    $payload['rfc'] = null;
                }
            }

            if ($existing) {
                $existing->update($payload);
                $client = $existing;
            } else {
                $client = Client::create($payload);
            }

            // Guardar datos complementarios del Excel en bitácora (sin duplicar si ya existe)
            $noteLines = $this->buildExtraNotes($v, $bankBundle['notas']);
            if (!empty($noteLines)) {
                $header = '[Importación Excel - Datos Complementarios]';
                $content = $header . "\n" . implode("\n", $noteLines);

                $existingNote = ClientComment::where('client_id', $client->id)
                    ->where('content', 'like', $header . '%')
                    ->first();

                if ($existingNote) {
                    $existingNote->update(['content' => $content]);
                } else {
                    ClientComment::create([
                        'client_id' => $client->id,
                        'user_id' => $user->id,
                        'content' => $content,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // No eliminar afiliados en rollback para prevenir pérdida de datos operativos
    }

    private function readSharedStrings(\ZipArchive $zip): array
    {
        $ss = [];
        if ($zip->locateName('xl/sharedStrings.xml') === false) {
            return $ss;
        }

        $xml = simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
        if (!$xml) {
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

    private function readSheetMap(\ZipArchive $zip): array
    {
        $wb = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
        $rels = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));

        $relMap = [];
        foreach ($rels->Relationship as $rel) {
            $relMap[(string) $rel['Id']] = (string) $rel['Target'];
        }

        $sheets = [];
        foreach ($wb->sheets->sheet as $s) {
            $name = (string) $s['name'];
            $rId = (string) $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            if (isset($relMap[$rId])) {
                $sheets[$name] = 'xl/' . ltrim($relMap[$rId], '/');
            }
        }

        return $sheets;
    }

    private function readSheetRows(\ZipArchive $zip, string $target, array $ss): array
    {
        $content = $zip->getFromName($target);
        if (!$content) {
            return [];
        }

        $xml = simplexml_load_string($content);
        if (!$xml || !isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rNum = (int) $row['r'];
            $vals = [];
            foreach ($row->c as $c) {
                $col = preg_replace('/[0-9]+/', '', (string) $c['r']);
                $t = (string) $c['t'];
                $v = isset($c->v) ? (string) $c->v : (isset($c->is->t) ? (string) $c->is->t : '');
                if ($t === 's' && $v !== '') {
                    $v = $ss[(int) $v] ?? '';
                }
                $v = trim(preg_replace('/\s+/', ' ', $v));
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

    private function parseDayOfMonth(string $val): ?int
    {
        $val = trim($val);
        if ($val === '' || !is_numeric($val)) {
            return null;
        }

        $num = (float) $val;
        // Fecha serial de Excel (ej. 46241 -> día del mes)
        if ($num >= 30000 && $num <= 80000) {
            $timestamp = (int) round(($num - 25569) * 86400);
            $day = (int) gmdate('j', $timestamp);
            return ($day >= 1 && $day <= 31) ? $day : null;
        }

        if ($num >= 1 && $num <= 31 && floor($num) == $num) {
            return (int) $num;
        }

        return null;
    }

    private function extractBankData(\ZipArchive $zip, array $sheets, array $ss): array
    {
        $skip = ['Activ', 'Beneficiarios', 'Pagos', 'Bancos', 'Saldos'];
        $result = [];

        foreach ($sheets as $sheetName => $target) {
            if (in_array($sheetName, $skip, true)) {
                continue;
            }

            $bankName = self::BANK_MAP[$sheetName] ?? strtoupper($sheetName);
            $rows = $this->readSheetRows($zip, $target, $ss);
            if (count($rows) <= 3) {
                continue;
            }

            $h1Sorted = [];
            foreach ($rows[1] ?? [] as $c => $v) {
                $h1Sorted[$this->colToNum($c)] = $v;
            }
            ksort($h1Sorted);

            $h2Sorted = [];
            foreach ($rows[2] ?? [] as $c => $v) {
                $h2Sorted[$this->colToNum($c)] = $v;
            }
            ksort($h2Sorted);

            $h3 = $rows[3] ?? [];

            foreach ($rows as $r => $rowVals) {
                if ($r <= 3) {
                    continue;
                }

                $claveRaw = trim((string) ($rowVals['A'] ?? ''));
                if ($claveRaw === '' || !preg_match('/^\d+$/', $claveRaw)) {
                    continue;
                }
                $clave = str_pad($claveRaw, 4, '0', STR_PAD_LEFT);

                $online = ['usuario' => '', 'password' => '', 'extra' => []];
                $movil = ['usuario' => '', 'password' => '', 'extra' => []];
                $accounts = [];
                $tdcs = [];

                foreach ($rowVals as $col => $val) {
                    if ($col === 'A' || $col === 'B' || $col === 'C') {
                        continue;
                    }
                    if ($val === '0' || $val === '#REF!' || $val === '#N/A') {
                        continue;
                    }

                    $sec1 = $this->resolveHeader($h1Sorted, $col);
                    // Ignorar bloques auxiliares de dispersión de nómina quincenal
                    if (stripos($sec1, 'Quincena') !== false || stripos($sec1, 'Compensaci') !== false) {
                        continue;
                    }

                    $sec2 = $this->resolveHeader($h2Sorted, $col);
                    $sub3 = $h3[$col] ?? '';

                    // Ignorar IDs autogenerados por fórmula en columnas vacías
                    if (stripos($sub3, 'ID Credito') !== false) {
                        continue;
                    }

                    // Credenciales en Línea
                    if (stripos($sec1, 'Línea') !== false || stripos($sec1, 'Linea') !== false) {
                        if (stripos($sub3, 'Usuario') !== false || stripos($sub3, 'Cliente') !== false) {
                            if ($online['usuario'] === '') {
                                $online['usuario'] = $val;
                            }
                        } elseif (stripos($sub3, 'Acceso') !== false || stripos($sub3, 'Contraseña') !== false) {
                            if ($online['password'] === '') {
                                $online['password'] = $val;
                            }
                        } else {
                            $label = $sub3 ?: $sec2;
                            if ($label !== '') {
                                $online['extra'][] = "{$label}: {$val}";
                            }
                        }
                        continue;
                    }

                    // Credenciales App Móvil
                    if (stripos($sec1, 'Movil') !== false || stripos($sec1, 'Móvil') !== false) {
                        if (stripos($sec2, 'Usuario') !== false || stripos($sub3, 'Usuario') !== false) {
                            if ($movil['usuario'] === '') {
                                $movil['usuario'] = $val;
                            }
                        } elseif (stripos($sec2, 'Contraseña') !== false || stripos($sub3, 'Contraseña') !== false) {
                            if ($movil['password'] === '') {
                                $movil['password'] = $val;
                            } else {
                                $movil['extra'][] = "Clave extra: {$val}";
                            }
                        } else {
                            $label = $sub3 ?: $sec2;
                            if ($label !== '') {
                                $movil['extra'][] = "{$label}: {$val}";
                            }
                        }
                        continue;
                    }

                    // Tarjeta de Crédito / Préstamo
                    if (
                        stripos($sec1, 'Tarjeta') !== false ||
                        stripos($sec1, 'TDC') !== false ||
                        stripos($sec1, 'Credito') !== false ||
                        stripos($sec1, 'Crédito') !== false ||
                        stripos($sec1, 'Prestamo') !== false
                    ) {
                        if (!isset($tdcs[$sec1])) {
                            $tdcs[$sec1] = [
                                'name' => $sec1,
                                'active' => false,
                                'clabe' => '',
                                'cuenta' => '',
                                'corte' => null,
                                'pago' => null,
                                'extra' => [],
                            ];
                        }

                        $tdcs[$sec1]['active'] = true;

                        if (stripos($sub3, 'CLABE') !== false) {
                            $tdcs[$sec1]['clabe'] = $val;
                        } elseif (stripos($sub3, 'Cuenta') !== false) {
                            $tdcs[$sec1]['cuenta'] = $val;
                        } elseif (stripos($sec2, 'Fecha') !== false && stripos($sub3, 'Corte') !== false) {
                            $tdcs[$sec1]['corte'] = $this->parseDayOfMonth($val);
                        } elseif (stripos($sec2, 'Fecha') !== false && stripos($sub3, 'Pago') !== false) {
                            $tdcs[$sec1]['pago'] = $this->parseDayOfMonth($val);
                        } elseif ($sub3 !== 'Abierta' && $sub3 !== 'Sí') {
                            $label = trim(($sec2 && $sec2 !== 'Datos Generales' ? "{$sec2} " : '') . $sub3);
                            if ($label !== '') {
                                $tdcs[$sec1]['extra'][] = "{$label}: {$val}";
                            }
                        }
                        continue;
                    }

                    // Cuentas de Depósito (Empresarial, Nómina, Digital, Débito)
                    if ($sec1 !== '') {
                        if (!isset($accounts[$sec1])) {
                            $accounts[$sec1] = [
                                'name' => $sec1,
                                'is_empresarial' => stripos($sec1, 'Empresarial') !== false,
                                'clabe' => '',
                                'cuenta' => '',
                                'extra' => [],
                            ];
                        }

                        if (stripos($sub3, 'CLABE') !== false) {
                            $accounts[$sec1]['clabe'] = $val;
                        } elseif (stripos($sub3, 'Cuenta') !== false) {
                            $accounts[$sec1]['cuenta'] = $val;
                        } elseif ($sub3 !== 'Abierta' && $sub3 !== 'Sí') {
                            $label = trim(($sec2 && $sec2 !== 'Datos Generales' ? "{$sec2} " : '') . $sub3);
                            if ($label !== '') {
                                $accounts[$sec1]['extra'][] = "{$label}: {$val}";
                            }
                        }
                    }
                }

                // Armar entradas estructuradas para clients.bancos
                $entries = [];
                $bankNotes = [];

                $defaultUser = $movil['usuario'] ?: $online['usuario'];
                $defaultPass = $movil['password'] ?: $online['password'];

                foreach ($accounts as $acc) {
                    $clabeOrAcc = $acc['clabe'] ?: $acc['cuenta'];
                    if ($clabeOrAcc === '' && empty($acc['extra'])) {
                        continue;
                    }

                    $u = $acc['is_empresarial'] ? ($online['usuario'] ?: $movil['usuario']) : $defaultUser;
                    $p = $acc['is_empresarial'] ? ($online['password'] ?: $movil['password']) : $defaultPass;

                    $entries[] = [
                        'banco' => $bankName,
                        'cuenta_clabe' => substr($clabeOrAcc, 0, 30),
                        'usuario' => substr($u, 0, 100),
                        'password' => substr($p, 0, 255),
                        'tiene_tdc' => false,
                        'fecha_corte' => null,
                        'fecha_pago' => null,
                    ];

                    $detailParts = [];
                    if ($acc['cuenta'] !== '' && $acc['clabe'] !== '') {
                        $detailParts[] = "Cuenta: {$acc['cuenta']}";
                    }
                    $detailParts = array_merge($detailParts, $acc['extra']);
                    if (!empty($detailParts)) {
                        $bankNotes[] = "{$bankName} ({$acc['name']}): " . implode(' | ', $detailParts);
                    }
                }

                foreach ($tdcs as $tdc) {
                    if (!$tdc['active']) {
                        continue;
                    }

                    $tdcClabe = $tdc['clabe'] ?: $tdc['cuenta'];
                    $attached = false;

                    // Si hay una sola cuenta de depósito y la TDC no tiene CLABE propia, combinarlas
                    if ($tdcClabe === '' && count($entries) === 1 && !$entries[0]['tiene_tdc']) {
                        $entries[0]['tiene_tdc'] = true;
                        $entries[0]['fecha_corte'] = $tdc['corte'];
                        $entries[0]['fecha_pago'] = $tdc['pago'];
                        $attached = true;
                    }

                    if (!$attached) {
                        $entries[] = [
                            'banco' => $bankName,
                            'cuenta_clabe' => substr($tdcClabe, 0, 30),
                            'usuario' => substr($defaultUser, 0, 100),
                            'password' => substr($defaultPass, 0, 255),
                            'tiene_tdc' => true,
                            'fecha_corte' => $tdc['corte'],
                            'fecha_pago' => $tdc['pago'],
                        ];
                    }

                    $detailParts = [];
                    if ($tdc['cuenta'] !== '' && $tdc['clabe'] !== '') {
                        $detailParts[] = "Cuenta: {$tdc['cuenta']}";
                    }
                    $detailParts = array_merge($detailParts, $tdc['extra']);
                    if (!empty($detailParts)) {
                        $bankNotes[] = "{$bankName} ({$tdc['name']}): " . implode(' | ', $detailParts);
                    }
                }

                // Si solo tiene credenciales de app/línea sin cuenta aún, registrar el banco
                if (empty($entries) && ($defaultUser !== '' || $defaultPass !== '' || !empty($movil['extra']) || !empty($online['extra']))) {
                    $entries[] = [
                        'banco' => $bankName,
                        'cuenta_clabe' => '',
                        'usuario' => substr($defaultUser, 0, 100),
                        'password' => substr($defaultPass, 0, 255),
                        'tiene_tdc' => false,
                        'fecha_corte' => null,
                        'fecha_pago' => null,
                    ];
                }

                if (!empty($movil['extra'])) {
                    $bankNotes[] = "{$bankName} (App Móvil): " . implode(' | ', $movil['extra']);
                }
                if (!empty($online['extra'])) {
                    $bankNotes[] = "{$bankName} (En Línea): " . implode(' | ', $online['extra']);
                }

                if (!empty($entries) || !empty($bankNotes)) {
                    // Eliminar duplicados exactos y filas redundantes sin CLABE/TDC cuando ya existe cuenta en el mismo banco
                    $hasClabeEntry = collect($entries)->contains(fn ($e) => $e['cuenta_clabe'] !== '');
                    $dedup = [];
                    foreach ($entries as $e) {
                        if ($hasClabeEntry && $e['cuenta_clabe'] === '' && !$e['tiene_tdc']) {
                            continue;
                        }
                        $sig = implode('|', [
                            $e['banco'],
                            $e['cuenta_clabe'],
                            $e['usuario'],
                            $e['password'],
                            $e['tiene_tdc'] ? '1' : '0',
                            (string) $e['fecha_corte'],
                            (string) $e['fecha_pago'],
                        ]);
                        $dedup[$sig] = $e;
                    }
                    $entries = array_values($dedup);

                    if (!isset($result[$clave])) {
                        $result[$clave] = ['bancos' => [], 'notas' => []];
                    }
                    $result[$clave]['bancos'] = array_merge($result[$clave]['bancos'], $entries);
                    $result[$clave]['notas'] = array_merge($result[$clave]['notas'], $bankNotes);
                }
            }
        }

        return $result;
    }

    private function buildExtraNotes(array $v, array $bankNotes): array
    {
        $lines = [];

        if (!empty($v['A'])) {
            $lines[] = "Depto COI: {$v['A']}";
        }
        if (!empty($v['C'])) {
            $lines[] = "Remite: {$v['C']}";
        }
        if (!empty($v['X'])) {
            $lines[] = "No. Equipo: {$v['X']}";
        }
        if (!empty($v['AL'])) {
            $lines[] = "Contraseña SAT: {$v['AL']}";
        }

        $emails = [
            ['Correo 1', 'Z', 'AA'],
            ['Correo 2', 'AB', 'AC'],
            ['Correo 3', 'AD', 'AE'],
            ['Correo Recuperación', 'AF', 'AG'],
        ];
        foreach ($emails as [$lbl, $cMail, $cPass]) {
            $m = trim((string) ($v[$cMail] ?? ''));
            $p = trim((string) ($v[$cPass] ?? ''));
            if ($m !== '' || $p !== '') {
                $lines[] = "{$lbl}: {$m}" . ($p !== '' ? " | Pass: {$p}" : '');
            }
        }

        $aspel = array_filter([
            !empty($v['AH']) ? "Correo: {$v['AH']}" : null,
            !empty($v['AI']) ? "Usuario: {$v['AI']}" : null,
            !empty($v['AJ']) ? "CDA: {$v['AJ']}" : null,
            !empty($v['AK']) ? "Pass: {$v['AK']}" : null,
        ]);
        if (!empty($aspel)) {
            $lines[] = 'Escritorio Aspel: ' . implode(' | ', $aspel);
        }

        $firebird = array_filter([
            !empty($v['AM']) ? "Correo: {$v['AM']}" : null,
            !empty($v['AN']) ? "Usuario: {$v['AN']}" : null,
            !empty($v['AO']) ? "Pass 1: {$v['AO']}" : null,
            !empty($v['AP']) ? "Pass 2: {$v['AP']}" : null,
        ]);
        if (!empty($firebird)) {
            $lines[] = 'Firebird Maestro: ' . implode(' | ', $firebird);
        }

        foreach ($bankNotes as $bn) {
            $lines[] = $bn;
        }

        return $lines;
    }
};
