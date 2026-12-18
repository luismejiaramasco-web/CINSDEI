<?php

namespace App\Http\Controllers;

use App\Models\AutomotiveCredit;
use App\Models\Client;
use App\Models\MpTerminal;
use App\Models\ZenfiReport;
use App\Services\AiSummaryService;
use App\Services\ZenfiImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ConcentradosController extends Controller
{
    /**
     * Réplica de 000 Saldos.xlsx:
     * Débitos (saldo cuentas + disponible créditos), Créditos (adeudo/pago) y Neto por afiliado y banco.
     */
    public function saldos(): Response
    {
        $clients = Client::select('id', 'clave', 'razon_social', 'bancos')
            ->orderByRaw('CASE WHEN clave IS NULL OR clave = "" THEN 1 ELSE 0 END, clave ASC')
            ->orderBy('razon_social')
            ->get();

        $rows = [];
        $banksSet = [];
        $totales = [
            'debitos_cuentas' => 0.0,
            'disponible_creditos' => 0.0,
            'disponible_total' => 0.0,
            'adeudo_total' => 0.0,
            'neto' => 0.0,
        ];

        foreach ($clients as $client) {
            $bancos = is_array($client->bancos) ? $client->bancos : [];
            $porBanco = [];
            $debitosCuentas = 0.0;
            $dispCreditos = 0.0;
            $adeudoTotal = 0.0;

            foreach ($bancos as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $bankName = trim((string) ($item['banco'] ?? 'OTRO')) ?: 'OTRO';
                $cat = $this->resolveCategory($item);
                $saldo = $this->toFloat($item['saldo'] ?? null);
                $disp = $this->toFloat($item['disponible'] ?? null);
                $adeudo = $this->toFloat($item['adeudo_pago'] ?? null);

                $banksSet[$bankName] = true;

                if (!isset($porBanco[$bankName])) {
                    $porBanco[$bankName] = [
                        'banco' => $bankName,
                        'debitos_cuentas' => 0.0,
                        'disponible_creditos' => 0.0,
                        'disponible_total' => 0.0,
                        'adeudo' => 0.0,
                        'neto' => 0.0,
                        'productos' => [],
                    ];
                }

                if ($cat === 'debito') {
                    $debitosCuentas += $saldo;
                    $porBanco[$bankName]['debitos_cuentas'] += $saldo;
                } elseif ($cat === 'tdc' || $cat === 'credito') {
                    $dispCreditos += $disp;
                    $adeudoTotal += $adeudo;
                    $porBanco[$bankName]['disponible_creditos'] += $disp;
                    $porBanco[$bankName]['adeudo'] += $adeudo;
                }

                $porBanco[$bankName]['productos'][] = [
                    'producto' => (string) ($item['producto'] ?? ($cat === 'tdc' ? 'TDC' : 'Cuenta')),
                    'categoria' => $cat,
                    'abierta' => (bool) ($item['abierta'] ?? false),
                    'cuenta_clabe' => (string) ($item['cuenta_clabe'] ?? ''),
                    'saldo' => $cat === 'debito' ? round($saldo, 2) : null,
                    'disponible' => ($cat === 'tdc' || $cat === 'credito') ? round($disp, 2) : null,
                    'adeudo_pago' => ($cat === 'tdc' || $cat === 'credito') ? round($adeudo, 2) : null,
                ];
            }

            foreach ($porBanco as &$pb) {
                $pb['debitos_cuentas'] = round($pb['debitos_cuentas'], 2);
                $pb['disponible_creditos'] = round($pb['disponible_creditos'], 2);
                $pb['disponible_total'] = round($pb['debitos_cuentas'] + $pb['disponible_creditos'], 2);
                $pb['adeudo'] = round($pb['adeudo'], 2);
                $pb['neto'] = round($pb['disponible_total'] - $pb['adeudo'], 2);
            }
            unset($pb);

            ksort($porBanco);

            $disponibleTotal = round($debitosCuentas + $dispCreditos, 2);
            $adeudoTotal = round($adeudoTotal, 2);
            $neto = round($disponibleTotal - $adeudoTotal, 2);

            $totales['debitos_cuentas'] += $debitosCuentas;
            $totales['disponible_creditos'] += $dispCreditos;
            $totales['disponible_total'] += $disponibleTotal;
            $totales['adeudo_total'] += $adeudoTotal;
            $totales['neto'] += $neto;

            $rows[] = [
                'client_id' => $client->id,
                'clave' => (string) ($client->clave ?? ''),
                'razon_social' => (string) $client->razon_social,
                'debitos_cuentas' => round($debitosCuentas, 2),
                'disponible_creditos' => round($dispCreditos, 2),
                'disponible_total' => $disponibleTotal,
                'adeudo_total' => $adeudoTotal,
                'neto' => $neto,
                'total_productos' => count($bancos),
                'por_banco' => array_values($porBanco),
            ];
        }

        foreach ($totales as $k => $v) {
            $totales[$k] = round($v, 2);
        }

        $banks = array_keys($banksSet);
        sort($banks);

        return Inertia::render('Concentrados/Saldos', [
            'rows' => $rows,
            'banks' => $banks,
            'totales' => $totales,
        ]);
    }

    /**
     * Réplica exacta de 000 Bancos.xlsx:
     * Matriz Afiliado x Banco x Sub-columna exacta (Em1, Em2, No1, No2, CD, NABE, Nomina 1..4, etc.)
     * más columnas de TDC / Crédito y clasificación por tipo para filtrar Nómina, Empresariales, Crédito y Sin nada.
     */
    public function bancos(): Response
    {
        $clients = Client::select('id', 'clave', 'razon_social', 'bancos')
            ->orderByRaw('CASE WHEN clave IS NULL OR clave = "" THEN 1 ELSE 0 END, clave ASC')
            ->orderBy('razon_social')
            ->get();

        $codeByName = array_flip(\App\Constants\SatBancos::excelCodeMap());
        $groupsMap = [];
        $rows = [];

        foreach ($clients as $client) {
            $bancos = is_array($client->bancos) ? $client->bancos : [];
            $cells = [];

            foreach ($bancos as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $bankName = trim((string) ($item['banco'] ?? ''));
                if ($bankName === '') {
                    continue;
                }

                $cat = $this->resolveCategory($item);
                if ($cat === 'acceso') {
                    continue;
                }

                $code = trim((string) ($item['codigo_banco'] ?? ($codeByName[$bankName] ?? '999')));
                $producto = trim((string) ($item['producto'] ?? ''));

                if (!isset($groupsMap[$bankName])) {
                    $groupsMap[$bankName] = $this->initBankMatrixGroup($code, $bankName);
                }

                $sub = $this->resolveExcelMatrixColumn($bankName, $producto, $cat);
                $colKey = $bankName . '||' . $sub['label'];

                if (!isset($groupsMap[$bankName]['columns'][$colKey])) {
                    $groupsMap[$bankName]['columns'][$colKey] = [
                        'key' => $colKey,
                        'label' => $sub['label'],
                        'categoria' => $cat,
                        'tipo' => $sub['tipo'],
                        'order' => $sub['order'],
                        'count' => 0,
                    ];
                }

                if (!isset($cells[$colKey])) {
                    $groupsMap[$bankName]['columns'][$colKey]['count']++;
                }

                $cells[$colKey] = [
                    'si' => true,
                    'abierta' => (bool) ($item['abierta'] ?? false),
                    'lista_para_depositar' => !empty($item['verificacion_banca']['path']) || !empty($item['lista_para_depositar']),
                    'verificacion_banca_url' => !empty($item['verificacion_banca']['path'])
                        ? '/storage/' . ltrim((string) $item['verificacion_banca']['path'], '/')
                        : null,
                    'banco' => $bankName,
                    'categoria' => $cat,
                    'tipo' => $sub['tipo'],
                    'producto' => $producto !== '' ? $producto : $sub['label'],
                    'cuenta_clabe' => (string) ($item['cuenta_clabe'] ?? ''),
                    'numero_cuenta' => (string) ($item['numero_cuenta'] ?? ''),
                    'saldo' => $cat === 'debito' ? $this->toFloat($item['saldo'] ?? null) : null,
                    'adeudo_pago' => ($cat === 'tdc' || $cat === 'credito') ? $this->toFloat($item['adeudo_pago'] ?? null) : null,
                ];
            }

            $rows[] = [
                'client_id' => $client->id,
                'clave' => (string) ($client->clave ?? ''),
                'razon_social' => (string) $client->razon_social,
                'total_cuentas' => count($cells),
                'cells' => $cells,
            ];
        }

        // Ordenar bancos por código Excel (002, 012, 014, ..., 072, ..., 729)
        uasort($groupsMap, static function (array $a, array $b): int {
            $cmp = strcmp($a['code'], $b['code']);
            return $cmp !== 0 ? $cmp : strcmp($a['banco'], $b['banco']);
        });

        $bankGroups = [];
        foreach ($groupsMap as $group) {
            $cols = array_values($group['columns']);
            usort($cols, static function (array $a, array $b): int {
                if ($a['order'] !== $b['order']) {
                    return $a['order'] <=> $b['order'];
                }
                return strcmp($a['label'], $b['label']);
            });
            $group['columns'] = $cols;
            $bankGroups[] = $group;
        }

        return Inertia::render('Concentrados/Bancos', [
            'rows' => $rows,
            'bankGroups' => $bankGroups,
        ]);
    }

    /**
     * Réplica de 000 Corte Pagos TDC y Creditos.xlsx:
     * Dos pestañas (TDC y CP / Créditos) con tarjetas física/digital, fechas de corte/pago e importes.
     */
    public function cortesPagos(): Response
    {
        $clients = Client::select('id', 'clave', 'razon_social', 'bancos')
            ->orderByRaw('CASE WHEN clave IS NULL OR clave = "" THEN 1 ELSE 0 END, clave ASC')
            ->orderBy('razon_social')
            ->get();

        $tdcRows = [];
        $cpRows = [];
        $banksSet = [];

        foreach ($clients as $client) {
            $bancos = is_array($client->bancos) ? $client->bancos : [];

            foreach ($bancos as $idx => $item) {
                if (!is_array($item)) {
                    continue;
                }

                $cat = $this->resolveCategory($item);
                if ($cat !== 'tdc' && $cat !== 'credito') {
                    continue;
                }

                $bankName = trim((string) ($item['banco'] ?? 'OTRO')) ?: 'OTRO';
                $banksSet[$bankName] = true;

                $row = [
                    'row_id' => $client->id . '_' . $idx,
                    'client_id' => $client->id,
                    'clave' => (string) ($client->clave ?? ''),
                    'razon_social' => (string) $client->razon_social,
                    'banco' => $bankName,
                    'producto' => (string) ($item['producto'] ?? ($cat === 'tdc' ? 'Tarjeta de Crédito' : 'Crédito')),
                    'categoria' => $cat,
                    'abierta' => (bool) ($item['abierta'] ?? false),
                    'numero_cuenta' => (string) ($item['numero_cuenta'] ?? ''),
                    'cuenta_clabe' => (string) ($item['cuenta_clabe'] ?? ''),
                    'id_credito' => (string) ($item['id_credito'] ?? ''),
                    'tarjeta_fisica' => is_array($item['tarjeta_fisica'] ?? null) ? $item['tarjeta_fisica'] : null,
                    'tarjeta_digital' => is_array($item['tarjeta_digital'] ?? null) ? $item['tarjeta_digital'] : null,
                    'fecha_corte' => isset($item['fecha_corte']) && $item['fecha_corte'] !== '' ? (int) $item['fecha_corte'] : null,
                    'fecha_corte_exacta' => (string) ($item['fecha_corte_exacta'] ?? ''),
                    'fecha_pago' => isset($item['fecha_pago']) && $item['fecha_pago'] !== '' ? (int) $item['fecha_pago'] : null,
                    'fecha_pago_exacta' => (string) ($item['fecha_pago_exacta'] ?? ''),
                    'limite' => $this->toFloat($item['limite'] ?? null),
                    'disponible' => $this->toFloat($item['disponible'] ?? null),
                    'adeudo_pago' => $this->toFloat($item['adeudo_pago'] ?? null),
                    'pago_minimo' => $this->toFloat($item['pago_minimo'] ?? null),
                ];

                if ($cat === 'tdc') {
                    $tdcRows[] = $row;
                } else {
                    $cpRows[] = $row;
                }
            }
        }

        $banks = array_keys($banksSet);
        sort($banks);

        return Inertia::render('Concentrados/CortesPagos', [
            'tdcRows' => $tdcRows,
            'cpRows' => $cpRows,
            'banks' => $banks,
        ]);
    }

    /**
     * Réplica de 722 Mercado Pago W.xlsx -> Hoja Terminales.
     */
    public function terminales(): Response
    {
        $terminals = MpTerminal::with('client:id,clave,razon_social')
            ->orderByRaw('CASE WHEN folio IS NULL OR folio = "" THEN 1 ELSE 0 END, folio ASC')
            ->orderBy('id')
            ->get();

        $clients = Client::select('id', 'clave', 'razon_social')
            ->orderBy('razon_social')
            ->get();

        return Inertia::render('Concentrados/Terminales', [
            'terminals' => $terminals,
            'hitosCatalog' => MpTerminal::HITOS_CATALOG,
            'clients' => $clients,
        ]);
    }

    public function storeTerminal(Request $request): RedirectResponse
    {
        $data = $this->validateTerminal($request);
        MpTerminal::create($data);

        return redirect()->back()->with('success', 'Terminal Mercado Pago registrada.');
    }

    public function updateTerminal(Request $request, MpTerminal $terminal): RedirectResponse
    {
        $data = $this->validateTerminal($request, $terminal->id);
        $terminal->update($data);

        return redirect()->back()->with('success', 'Terminal Mercado Pago actualizada.');
    }

    public function destroyTerminal(MpTerminal $terminal): RedirectResponse
    {
        $terminal->delete();

        return redirect()->back()->with('success', 'Terminal Mercado Pago eliminada.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTerminal(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = 'unique:mp_terminals,serie' . ($ignoreId !== null ? ',' . $ignoreId : '');

        $validated = $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'folio' => 'nullable|string|max:20',
            'serie' => ['required', 'string', 'max:80', $uniqueRule],
            'fecha_recibida' => 'nullable|date',
            'tramito' => 'nullable|string|max:120',
            'nombre' => 'nullable|string|max:255',
            'nombre_comercial' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|string|max:255',
            'direccion' => 'nullable|string',
            'fecha_registro' => 'nullable|date',
            'observaciones' => 'nullable|string',
            'cobros_unicos' => 'nullable|integer|min:0',
            'pago_corte_1' => 'nullable|numeric',
            'pago_corte_2' => 'nullable|numeric',
            'hitos' => 'nullable|array',
            'hitos.*.cumplido' => 'nullable|boolean',
            'hitos.*.importe' => 'nullable|numeric|min:0',
            'hitos.*.fecha' => 'nullable|date',
        ]);

        $validated['cobros_unicos'] = (int) ($validated['cobros_unicos'] ?? 0);
        $validated['pago_corte_1'] = round((float) ($validated['pago_corte_1'] ?? 0), 2);
        $validated['pago_corte_2'] = round((float) ($validated['pago_corte_2'] ?? 0), 2);

        // Normalizar hitos contra el catálogo oficial
        $cleanHitos = [];
        $inputHitos = is_array($validated['hitos'] ?? null) ? $validated['hitos'] : [];
        foreach (MpTerminal::HITOS_CATALOG as $meta) {
            $k = $meta['key'];
            $entry = is_array($inputHitos[$k] ?? null) ? $inputHitos[$k] : [];
            $cumplido = !empty($entry['cumplido']) || !empty($entry['fecha']);
            $cleanHitos[$k] = [
                'cumplido' => $cumplido,
                'importe' => $cumplido
                    ? round((float) (isset($entry['importe']) && (float) $entry['importe'] > 0 ? $entry['importe'] : $meta['premio']), 2)
                    : 0.0,
                'fecha' => !empty($entry['fecha']) ? (string) $entry['fecha'] : null,
            ];
        }
        $validated['hitos'] = $cleanHitos;

        return $validated;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function resolveCategory(array $item): string
    {
        $cat = (string) ($item['categoria'] ?? '');
        if (in_array($cat, ['debito', 'tdc', 'credito', 'acceso', 'terminal'], true)) {
            return $cat;
        }
        if (!empty($item['tiene_tdc'])) {
            return 'tdc';
        }
        return 'debito';
    }

    private function toFloat(mixed $value): float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return 0.0;
        }
        return round((float) $value, 2);
    }

    /**
     * Inicializa las sub-columnas base idénticas a 000 Bancos.xlsx para cada banco activo.
     *
     * @return array{code: string, banco: string, columns: array<string, array<string, mixed>>}
     */
    private function initBankMatrixGroup(string $code, string $bankName): array
    {
        $templates = [
            'BANAMEX' => [
                ['Em1', 'debito', 'empresarial', 10],
                ['No1', 'debito', 'nomina', 30],
                ['No2', 'debito', 'nomina', 31],
            ],
            'BBVA MEXICO' => [
                ['Em1', 'debito', 'empresarial', 10],
                ['Em2', 'debito', 'empresarial', 11],
                ['No1', 'debito', 'nomina', 30],
                ['No2', 'debito', 'nomina', 31],
            ],
            'SANTANDER' => [
                ['Em1', 'debito', 'empresarial', 10],
                ['CD', 'debito', 'digital', 25],
                ['No1', 'debito', 'nomina', 30],
                ['No2', 'debito', 'nomina', 31],
                ['NABE', 'debito', 'nomina', 40],
            ],
            'BANORTE' => [
                ['Em1', 'debito', 'empresarial', 10],
                ['Inversión Negocios', 'debito', 'empresarial', 15],
                ['Enlace Personal', 'debito', 'nomina', 20],
                ['Inversión Enlace Personal', 'debito', 'inversion', 21],
                ['Nomina 1', 'debito', 'nomina', 30],
                ['Nomina 2', 'debito', 'nomina', 31],
                ['Nomina 3', 'debito', 'nomina', 32],
                ['Nomina 4', 'debito', 'nomina', 33],
            ],
            'AZTECA' => [
                ['Em1', 'debito', 'empresarial', 10],
                ['Guardadito', 'debito', 'nomina', 28],
                ['Nomina', 'debito', 'nomina', 30],
            ],
            'BANCOPPEL' => [
                ['Em1', 'debito', 'empresarial', 10],
                ['No1', 'debito', 'nomina', 30],
                ['Efectiva Digital 1', 'debito', 'digital', 35],
                ['Efectiva Digital 2', 'debito', 'digital', 36],
            ],
        ];

        $columns = [];
        $baseCols = $templates[$bankName] ?? [
            ['Em1', 'debito', 'empresarial', 10],
            ['No1', 'debito', 'nomina', 30],
            ['No2', 'debito', 'nomina', 31],
        ];

        foreach ($baseCols as [$label, $cat, $tipo, $order]) {
            $colKey = $bankName . '||' . $label;
            $columns[$colKey] = [
                'key' => $colKey,
                'label' => $label,
                'categoria' => $cat,
                'tipo' => $tipo,
                'order' => $order,
                'count' => 0,
            ];
        }

        return [
            'code' => $code,
            'banco' => $bankName,
            'columns' => $columns,
        ];
    }

    /**
     * Mapea cada producto del banco a la sub-columna exacta de 000 Bancos.xlsx y su tipo de filtro.
     *
     * @return array{label: string, tipo: string, order: int}
     */
    private function resolveExcelMatrixColumn(string $bankName, string $producto, string $cat): array
    {
        if ($cat === 'tdc') {
            return ['label' => 'TDC', 'tipo' => 'credito', 'order' => 80];
        }
        if ($cat === 'credito') {
            return ['label' => 'Crédito', 'tipo' => 'credito', 'order' => 90];
        }
        if ($cat === 'terminal') {
            return ['label' => 'Terminal MP', 'tipo' => 'terminal', 'order' => 95];
        }

        $p = mb_strtolower(trim($producto));

        if (str_contains($p, 'abierta en linea') || str_contains($p, 'abierta en línea')) {
            return ['label' => 'NABE', 'tipo' => 'nomina', 'order' => 40];
        }
        if (str_contains($p, 'empresarial 2')) {
            return ['label' => 'Em2', 'tipo' => 'empresarial', 'order' => 11];
        }
        if (str_contains($p, 'empresarial')) {
            return ['label' => 'Em1', 'tipo' => 'empresarial', 'order' => 10];
        }
        if (str_contains($p, 'inversión negocios') || str_contains($p, 'inversion negocios')) {
            return ['label' => 'Inversión Negocios', 'tipo' => 'empresarial', 'order' => 15];
        }
        if (str_contains($p, 'inversión enlace') || str_contains($p, 'inversion enlace')) {
            return ['label' => 'Inversión Enlace Personal', 'tipo' => 'inversion', 'order' => 21];
        }
        if (str_contains($p, 'enlace personal')) {
            return ['label' => 'Enlace Personal', 'tipo' => 'nomina', 'order' => 20];
        }
        if (str_contains($p, 'efectiva digital 2')) {
            return ['label' => 'Efectiva Digital 2', 'tipo' => 'digital', 'order' => 36];
        }
        if (str_contains($p, 'efectiva digital 1')) {
            return ['label' => 'Efectiva Digital 1', 'tipo' => 'digital', 'order' => 35];
        }
        if (str_contains($p, 'digital')) {
            return ['label' => 'CD', 'tipo' => 'digital', 'order' => 25];
        }
        if (str_contains($p, 'guardadito')) {
            return ['label' => 'Guardadito', 'tipo' => 'nomina', 'order' => 28];
        }
        if (str_contains($p, 'scotia')) {
            return ['label' => 'Cuenta Scotia', 'tipo' => 'nomina', 'order' => 34];
        }

        // Banorte usa "Nomina 1..4", Azteca usa "Nomina", los demás bancos usan "No1 / No2" igual a 000 Bancos.xlsx
        if ($bankName === 'BANORTE') {
            if (str_contains($p, 'nomina 4') || str_contains($p, 'nómina 4')) {
                return ['label' => 'Nomina 4', 'tipo' => 'nomina', 'order' => 33];
            }
            if (str_contains($p, 'nomina 3') || str_contains($p, 'nómina 3')) {
                return ['label' => 'Nomina 3', 'tipo' => 'nomina', 'order' => 32];
            }
            if (str_contains($p, 'nomina 2') || str_contains($p, 'nómina 2')) {
                return ['label' => 'Nomina 2', 'tipo' => 'nomina', 'order' => 31];
            }
            return ['label' => 'Nomina 1', 'tipo' => 'nomina', 'order' => 30];
        }

        if ($bankName === 'AZTECA') {
            return ['label' => 'Nomina', 'tipo' => 'nomina', 'order' => 30];
        }

        if (str_contains($p, 'nomina 2') || str_contains($p, 'nómina 2')) {
            return ['label' => 'No2', 'tipo' => 'nomina', 'order' => 31];
        }

        return ['label' => 'No1', 'tipo' => 'nomina', 'order' => 30];
    }

    /**
     * Reporte Especial: Observaciones Financieras (Concentrado ZENFIS + Galería + Diagnóstico IA).
     */
    public function observacionesFinancieras(): Response
    {
        $reports = ZenfiReport::orderBy('clave')
            ->get()
            ->map(static fn (ZenfiReport $r): array => [
                'id' => $r->id,
                'client_id' => $r->client_id,
                'clave' => $r->clave,
                'nombre_completo' => $r->nombre_completo,
                'fecha_consulta' => $r->fecha_consulta ? $r->fecha_consulta->format('Y-m-d') : null,
                'puntos' => $r->puntos,
                'estatus_calificacion' => $r->estatus_calificacion,
                'cuentas_activas' => $r->cuentas_activas,
                'consultas_buro' => $r->consultas_buro,
                'alertas' => $r->alertas,
                'puntualidad' => $r->puntualidad,
                'uso_creditos' => $r->uso_creditos,
                'anos_experiencia' => $r->anos_experiencia,
                'detalle_cuentas' => $r->detalle_cuentas ?? [],
                'images' => $r->images ?? [],
                'ai_analysis' => $r->ai_analysis,
                'ai_generated_at' => $r->ai_generated_at ? $r->ai_generated_at->toIso8601String() : null,
            ])
            ->values();

        return Inertia::render('Concentrados/ObservacionesFinancieras', [
            'reports' => $reports,
            'imageCategories' => ZenfiImporter::IMAGE_CATEGORIES,
        ]);
    }

    public function analyzeZenfi(ZenfiReport $report, AiSummaryService $aiService): JsonResponse
    {
        @set_time_limit(120);
        // Al pulsar "Actualizar Análisis IA", reescanear OCR de capturas y sincronizar puntaje/métricas detectadas
        $result = $aiService->analyzeZenfiReport($report, true, true);

        if (empty($result['ok'])) {
            return response()->json([
                'message' => $result['error'] ?? 'No se pudo generar el análisis con IA.',
            ], 422);
        }

        return response()->json($result);
    }

    public function updateZenfi(Request $request, ZenfiReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'fecha_consulta' => 'nullable|date',
            'puntos' => 'nullable|integer|min:300|max:900',
            'estatus_calificacion' => 'nullable|string|max:255',
            'cuentas_activas' => 'nullable|integer|min:0|max:999',
            'consultas_buro' => 'nullable|integer|min:0|max:999',
            'alertas' => 'nullable|integer|min:0|max:999',
            'puntualidad' => 'nullable|numeric|min:0|max:100',
            'uso_creditos' => 'nullable|numeric|min:0|max:999',
            'anos_experiencia' => 'nullable|integer|min:0|max:99',
        ]);

        if (isset($validated['puntos']) && $validated['puntos'] !== null && empty($validated['estatus_calificacion'])) {
            $validated['estatus_calificacion'] = ZenfiImporter::scoreLabel((int) $validated['puntos']);
        }

        $report->update($validated);

        return redirect()->back();
    }

    /**
     * Sube una o múltiples capturas de Zenfi en un solo paso, las clasifica automáticamente
     * y opcionalmente dispara el análisis IA (Groq + OCR/Vision) al instante.
     */
    public function uploadZenfiImage(Request $request, ZenfiReport $report, AiSummaryService $aiService): JsonResponse|RedirectResponse
    {
        @set_time_limit(120);

        $validated = $request->validate([
            'images' => 'nullable|array|min:1|max:25',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:10240',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'replace_existing' => 'nullable|boolean',
            'auto_analyze' => 'nullable|boolean',
        ]);

        $files = $request->file('images') ?: ($request->file('image') ? [$request->file('image')] : []);
        if (empty($files)) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Selecciona al menos una imagen para subir.'], 422);
            }
            return redirect()->back();
        }

        $replaceExisting = (bool) ($validated['replace_existing'] ?? false);
        $autoAnalyze = array_key_exists('auto_analyze', $validated) ? (bool) $validated['auto_analyze'] : true;

        $disk = Storage::disk('public');
        $images = is_array($report->images) ? $report->images : [];

        if ($replaceExisting) {
            foreach ($images as $oldImg) {
                if (!empty($oldImg['path'])) {
                    $disk->delete((string) $oldImg['path']);
                }
            }
            $images = [];
        }

        $uploadedCount = 0;
        foreach ($files as $file) {
            $path = $file->store("zenfi/{$report->clave}", 'public');
            $origName = $file->getClientOriginalName();
            // Clasificación inicial por nombre; OCR/Vision y Groq la refinan inmediatamente después
            $category = ZenfiImporter::classifyImage($origName);

            $images[] = [
                'path' => $path,
                'file_name' => $origName,
                'rel_path' => $origName,
                'category' => $category,
                'label' => ZenfiImporter::IMAGE_CATEGORIES[$category] ?? 'Captura',
                'size' => $file->getSize(),
                'ocr_text' => null,
                'manual' => true,
            ];
            $uploadedCount++;
        }

        $report->images = ZenfiImporter::sortImages($images);
        if ($replaceExisting) {
            $report->fecha_consulta = now()->toDateString();
        }
        $report->save();

        $aiResult = null;
        if ($autoAnalyze) {
            $aiResult = $aiService->analyzeZenfiReport($report, true);
        }

        if ($request->wantsJson()) {
            $report->refresh();
            return response()->json([
                'ok' => true,
                'uploaded_count' => $uploadedCount,
                'images' => $report->images ?? [],
                'fecha_consulta' => $report->fecha_consulta ? $report->fecha_consulta->format('Y-m-d') : null,
                'metrics' => [
                    'puntos' => $report->puntos,
                    'estatus_calificacion' => $report->estatus_calificacion,
                    'cuentas_activas' => $report->cuentas_activas,
                    'consultas_buro' => $report->consultas_buro,
                    'alertas' => $report->alertas,
                    'puntualidad' => $report->puntualidad,
                    'uso_creditos' => $report->uso_creditos,
                    'anos_experiencia' => $report->anos_experiencia,
                ],
                'analysis' => $report->ai_analysis,
                'generated_at' => $report->ai_generated_at ? $report->ai_generated_at->toIso8601String() : null,
                'ai_error' => ($aiResult && empty($aiResult['ok'])) ? ($aiResult['error'] ?? null) : null,
            ]);
        }

        return redirect()->back();
    }

    /**
     * Reporte de Relación de Créditos Automotrices (anexados a afiliados y visibles en Agenda).
     */
    public function creditosAutomotrices(): Response
    {
        $credits = AutomotiveCredit::with('client:id,clave,razon_social,rfc')
            ->orderByRaw('CASE WHEN secuencia IS NULL OR secuencia = "" THEN 1 ELSE 0 END, secuencia ASC')
            ->orderBy('afiliado_nombre')
            ->get();

        $clients = Client::select('id', 'clave', 'razon_social')
            ->orderByRaw('CASE WHEN clave IS NULL OR clave = "" THEN 1 ELSE 0 END, clave ASC')
            ->orderBy('razon_social')
            ->get();

        $activeCredits = $credits->where('activo', true);
        $mensualidadRef = 0.0;
        $now = now();
        foreach ($activeCredits as $c) {
            $amt = $c->resolveAmountForPayment($now->copy()->addMonth(), 1);
            if ($amt !== null) {
                $mensualidadRef += $amt;
            }
        }

        return Inertia::render('Concentrados/CreditosAutomotrices', [
            'credits' => $credits,
            'clients' => $clients,
            'summary' => [
                'total_creditos' => $credits->count(),
                'activos' => $activeCredits->count(),
                'monto_credito_total' => round((float) $credits->sum('monto_credito'), 2),
                'monto_total_pagar' => round((float) $credits->sum('monto_total_pagar'), 2),
                'mensualidad_estimada' => round($mensualidadRef, 2),
            ],
        ]);
    }

    public function storeAutomotiveCredit(Request $request): RedirectResponse
    {
        $data = $this->validateAutomotiveCredit($request);
        AutomotiveCredit::create($data);

        return redirect()->back()->with('success', 'Crédito automotriz registrado correctamente.');
    }

    public function updateAutomotiveCredit(Request $request, AutomotiveCredit $credit): RedirectResponse
    {
        $data = $this->validateAutomotiveCredit($request);
        $credit->update($data);

        return redirect()->back()->with('success', 'Crédito automotriz actualizado correctamente.');
    }

    public function destroyAutomotiveCredit(AutomotiveCredit $credit): RedirectResponse
    {
        $credit->delete();

        return redirect()->back()->with('success', 'Crédito automotriz eliminado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAutomotiveCredit(Request $request): array
    {
        $validated = $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'secuencia' => 'nullable|string|max:20',
            'afiliado_nombre' => 'nullable|string|max:255',
            'tipo_credito' => 'nullable|string|max:80',
            'fecha_inicio' => 'nullable|date',
            'vehiculo_marca' => 'required|string|max:100',
            'vehiculo_linea' => 'required|string|max:255',
            'vehiculo_modelo' => 'nullable|string|max:20',
            'vehiculo_serie' => 'nullable|string|max:100',
            'acreedor' => 'required|string|max:255',
            'monto_credito' => 'required|numeric|min:0',
            'monto_total_pagar' => 'required|numeric|min:0',
            'plazo_meses' => 'required|integer|min:1|max:240',
            'dia_pago' => 'required|integer|min:1|max:31',
            'primer_pago_fecha' => 'nullable|date',
            'fecha_pago_texto' => 'nullable|string|max:255',
            'pago_inicial_fecha' => 'nullable|date',
            'pago_inicial_concepto' => 'nullable|string|max:120',
            'pago_inicial_importe' => 'nullable|numeric|min:0',
            'pagos_detalle' => 'nullable|array',
            'pagos_detalle.*.etiqueta' => 'required_with:pagos_detalle|string|max:180',
            'pagos_detalle.*.importe' => 'required_with:pagos_detalle|numeric|min:0',
            'pagos_detalle.*.desde_pago' => 'nullable|integer|min:1',
            'pagos_detalle.*.hasta_pago' => 'nullable|integer|min:1',
            'pagos_detalle.*.desde_mes' => 'nullable|string|max:7',
            'pagos_detalle.*.hasta_mes' => 'nullable|string|max:7',
            'pagos_detalle.*.nota' => 'nullable|string|max:255',
            'instituciones_pago' => 'nullable|array',
            'instituciones_pago.*' => 'nullable|string|max:255',
            'activo' => 'nullable|boolean',
        ]);

        if (!empty($validated['client_id'])) {
            $client = Client::find($validated['client_id']);
            if ($client) {
                $validated['afiliado_nombre'] = $validated['afiliado_nombre'] ?: $client->razon_social;
                $validated['secuencia'] = $validated['secuencia'] ?: $client->clave;
            }
        }

        $validated['afiliado_nombre'] = trim((string) ($validated['afiliado_nombre'] ?? '')) ?: 'Sin afiliado';
        $validated['tipo_credito'] = trim((string) ($validated['tipo_credito'] ?? '')) ?: 'Automotriz';
        $validated['fecha_pago_texto'] = trim((string) ($validated['fecha_pago_texto'] ?? ''))
            ?: sprintf('Día %02d de cada mes', (int) $validated['dia_pago']);
        $validated['instituciones_pago'] = array_values(array_filter(
            array_map(static fn ($line) => trim((string) $line), $validated['instituciones_pago'] ?? []),
            static fn ($line) => $line !== ''
        ));
        $validated['pagos_detalle'] = array_values($validated['pagos_detalle'] ?? []);
        $validated['activo'] = $request->boolean('activo', true);

        return $validated;
    }
}
