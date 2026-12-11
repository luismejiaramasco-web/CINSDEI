<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\MpTerminal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     * Réplica de 000 Bancos.xlsx:
     * Matriz Afiliado x Banco mostrando cuentas/productos abiertos (Sí + etiquetas cortas).
     */
    public function bancos(): Response
    {
        $clients = Client::select('id', 'clave', 'razon_social', 'bancos')
            ->orderByRaw('CASE WHEN clave IS NULL OR clave = "" THEN 1 ELSE 0 END, clave ASC')
            ->orderBy('razon_social')
            ->get();

        $bankCounts = [];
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
                $abierta = (bool) ($item['abierta'] ?? false);
                $hasAccount = !empty($item['cuenta_clabe']) || !empty($item['numero_cuenta']) || $abierta || $cat === 'tdc' || $cat === 'credito';

                if (!$hasAccount) {
                    continue;
                }

                $bankCounts[$bankName] = ($bankCounts[$bankName] ?? 0) + 1;

                if (!isset($cells[$bankName])) {
                    $cells[$bankName] = [];
                }

                $producto = trim((string) ($item['producto'] ?? ''));
                $cells[$bankName][] = [
                    'tag' => $this->shortProductTag($producto, $cat),
                    'producto' => $producto !== '' ? $producto : strtoupper($cat),
                    'categoria' => $cat,
                    'abierta' => $abierta,
                ];
            }

            $rows[] = [
                'client_id' => $client->id,
                'clave' => (string) ($client->clave ?? ''),
                'razon_social' => (string) $client->razon_social,
                'total_bancos' => count($cells),
                'cells' => $cells,
            ];
        }

        // Ordenar columnas de bancos por frecuencia descendente para mostrar primero los más usados
        arsort($bankCounts);
        $bankColumns = [];
        foreach ($bankCounts as $name => $count) {
            $bankColumns[] = [
                'banco' => $name,
                'count' => $count,
            ];
        }

        return Inertia::render('Concentrados/Bancos', [
            'rows' => $rows,
            'bankColumns' => $bankColumns,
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

    private function shortProductTag(string $producto, string $cat): string
    {
        $p = mb_strtolower($producto);
        if (str_contains($p, 'empresarial 2')) {
            return 'Em2';
        }
        if (str_contains($p, 'empresarial')) {
            return 'Em1';
        }
        if (str_contains($p, 'abierta en linea')) {
            return 'NABE';
        }
        if (str_contains($p, 'nomina 4') || str_contains($p, 'nómina 4')) {
            return 'No4';
        }
        if (str_contains($p, 'nomina 3') || str_contains($p, 'nómina 3')) {
            return 'No3';
        }
        if (str_contains($p, 'nomina 2') || str_contains($p, 'nómina 2')) {
            return 'No2';
        }
        if (str_contains($p, 'nomina') || str_contains($p, 'nómina')) {
            return 'No1';
        }
        if (str_contains($p, 'digital')) {
            return 'CD';
        }
        if (str_contains($p, 'inversión') || str_contains($p, 'inversion')) {
            return 'Inv';
        }
        if (str_contains($p, 'debito') || str_contains($p, 'débito')) {
            return 'Deb';
        }
        if (str_contains($p, 'enlace')) {
            return 'EP';
        }
        if (str_contains($p, 'guardadito')) {
            return 'Gua';
        }
        if ($cat === 'tdc') {
            return 'TDC';
        }
        if ($cat === 'credito') {
            return 'CP';
        }
        if ($cat === 'terminal') {
            return 'MP';
        }

        return 'Sí';
    }
}
