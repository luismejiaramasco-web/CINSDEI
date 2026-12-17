<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Attendance;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\Employee;
use App\Models\MpTerminal;
use App\Models\ZenfiReport;
use App\Services\AiSummaryService;
use App\Services\MunicipiosDocumentsImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (!$user->hasPermission('dashboard.view')) {
            $fallback = $user->firstAllowedRoute();
            return redirect()->route($fallback === 'dashboard' ? 'profile.edit' : $fallback);
        }

        $userId = $user->id;
        $now = now();

        // 1. Citas programadas para el día de hoy
        $todayAppointments = Appointment::with([
            'client:id,razon_social,calle,numero_ext,colonia,municipio,estado,cp,contactos',
            'assignedUser:id,name',
        ])
            ->whereDate('start_time', today())
            ->where(function ($q) use ($userId, $user) {
                if ($user->isAdmin()) {
                    return;
                }
                $q->where('user_id', $userId)
                    ->orWhere('assigned_user_id', $userId);
            })
            ->orderBy('start_time')
            ->get();

        $todayRouteUrl = null;
        if ($todayAppointments->isNotEmpty()) {
            $stops = [];
            foreach ($todayAppointments as $app) {
                if ($app->client) {
                    $addrParts = array_filter([
                        $app->client->calle,
                        $app->client->numero_ext ? '#' . $app->client->numero_ext : null,
                        $app->client->colonia,
                        $app->client->municipio,
                        $app->client->estado,
                        $app->client->cp,
                    ]);
                    $addr = implode(', ', $addrParts);
                    if ($addr !== '') {
                        $stops[] = $addr;
                    }
                }
            }
            if (count($stops) === 1) {
                $todayRouteUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($stops[0]);
            } elseif (count($stops) > 1) {
                $dest = end($stops);
                $waypoints = implode('|', array_map('urlencode', array_slice($stops, 0, -1)));
                $todayRouteUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($dest) . '&waypoints=' . $waypoints;
            }
        }

        // 2. Afiliados, Saldos Consolidados y Próximos Pagos/Cortes (en una sola lectura)
        $allClients = Client::select('id', 'clave', 'razon_social', 'rfc', 'bancos')
            ->orderByRaw("CASE WHEN clave IS NULL OR clave = '' THEN 1 ELSE 0 END ASC")
            ->orderBy('clave')
            ->orderBy('razon_social')
            ->get();

        $debitosCuentas = 0.0;
        $disponibleCreditos = 0.0;
        $adeudoTotal = 0.0;
        $clientsWithoutBanks = 0;
        $upcomingPayments = [];

        foreach ($allClients as $c) {
            $bancos = is_array($c->bancos) ? $c->bancos : [];
            $hasRealAccount = false;

            foreach ($bancos as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $cat = $this->resolveBankCategory($item);
                if ($cat !== 'acceso') {
                    $hasRealAccount = true;
                }

                if ($cat === 'debito') {
                    $debitosCuentas += $this->toFloat($item['saldo'] ?? null);
                } elseif ($cat === 'tdc' || $cat === 'credito') {
                    $disponibleCreditos += $this->toFloat($item['disponible'] ?? null);
                    $adeudo = $this->toFloat($item['adeudo_pago'] ?? null);
                    $adeudoTotal += $adeudo;

                    $bankName = trim((string) ($item['banco'] ?? 'BANCO'));
                    $producto = trim((string) ($item['producto'] ?? ($cat === 'tdc' ? 'TDC' : 'Crédito')));
                    $pagoDia = isset($item['fecha_pago']) && is_numeric($item['fecha_pago']) ? (int) $item['fecha_pago'] : null;
                    $corteDia = isset($item['fecha_corte']) && is_numeric($item['fecha_corte']) ? (int) $item['fecha_corte'] : null;

                    if ($pagoDia !== null && $pagoDia >= 1 && $pagoDia <= 31) {
                        $days = $this->daysUntilDayOfMonth($pagoDia, $now);
                        if ($days <= 7) {
                            $upcomingPayments[] = [
                                'client_id' => $c->id,
                                'clave' => (string) ($c->clave ?? ''),
                                'razon_social' => (string) $c->razon_social,
                                'banco' => $bankName,
                                'producto' => $producto,
                                'evento' => 'Pago',
                                'dia' => $pagoDia,
                                'dias_restantes' => $days,
                                'adeudo' => $adeudo,
                                'pago_minimo' => $this->toFloat($item['pago_minimo'] ?? null),
                            ];
                        }
                    }

                    if ($corteDia !== null && $corteDia >= 1 && $corteDia <= 31) {
                        $days = $this->daysUntilDayOfMonth($corteDia, $now);
                        if ($days <= 5) {
                            $upcomingPayments[] = [
                                'client_id' => $c->id,
                                'clave' => (string) ($c->clave ?? ''),
                                'razon_social' => (string) $c->razon_social,
                                'banco' => $bankName,
                                'producto' => $producto,
                                'evento' => 'Corte',
                                'dia' => $corteDia,
                                'dias_restantes' => $days,
                                'adeudo' => $adeudo,
                                'pago_minimo' => $this->toFloat($item['pago_minimo'] ?? null),
                            ];
                        }
                    }
                }
            }

            if (!$hasRealAccount) {
                $clientsWithoutBanks++;
            }
        }

        usort($upcomingPayments, static function (array $a, array $b): int {
            if ($a['dias_restantes'] !== $b['dias_restantes']) {
                return $a['dias_restantes'] <=> $b['dias_restantes'];
            }
            if ($a['evento'] !== $b['evento']) {
                return $a['evento'] === 'Pago' ? -1 : 1;
            }
            return $b['adeudo'] <=> $a['adeudo'];
        });
        $upcomingPayments = array_slice($upcomingPayments, 0, 12);

        $disponibleTotal = round($debitosCuentas + $disponibleCreditos, 2);
        $financial = [
            'debitos_cuentas' => round($debitosCuentas, 2),
            'disponible_creditos' => round($disponibleCreditos, 2),
            'disponible_total' => $disponibleTotal,
            'adeudo_total' => round($adeudoTotal, 2),
            'neto' => round($disponibleTotal - $adeudoTotal, 2),
        ];

        // 3. Expedientes completos en el mes actual (9/9)
        $requiredDocsCount = count(MunicipiosDocumentsImporter::DOCUMENT_TITLES);
        $docsThisMonth = ClientDocument::select('client_id', 'document_type')
            ->where('year', (int) $now->year)
            ->where('month', (int) $now->month)
            ->get();

        $typesByClient = [];
        foreach ($docsThisMonth as $d) {
            if (isset(MunicipiosDocumentsImporter::DOCUMENT_TITLES[(string) $d->document_type])) {
                $typesByClient[(int) $d->client_id][(string) $d->document_type] = true;
            }
        }
        $expedientesCompletosMes = 0;
        foreach ($typesByClient as $types) {
            if (count($types) >= $requiredDocsCount) {
                $expedientesCompletosMes++;
            }
        }

        // 4. Observaciones Financieras (ZENFIS)
        $zenfiRows = ZenfiReport::select('puntos', 'alertas')->get();
        $zenfiScores = $zenfiRows->pluck('puntos')->filter(static fn ($p): bool => $p !== null);
        $zenfiStats = [
            'total' => $zenfiRows->count(),
            'calificados' => $zenfiScores->count(),
            'promedio' => $zenfiScores->count() > 0 ? (int) round($zenfiScores->avg()) : 0,
            'con_alertas' => $zenfiRows->filter(static fn ($z): bool => (int) ($z->alertas ?? 0) > 0)->count(),
            'score_bajo' => $zenfiScores->filter(static fn ($p): bool => (int) $p < 650)->count(),
        ];

        // 5. Terminales Mercado Pago
        $terminals = MpTerminal::all();
        $terminalStats = [
            'total' => $terminals->count(),
            'pendientes_verificacion' => $terminals->filter(static fn (MpTerminal $t): bool => abs((float) $t->verificacion) > 0.01)->count(),
        ];

        // 6. Reloj Checador (Asistencias de hoy)
        $activeEmployeesCount = Employee::where('activo', true)->count();
        $todayPunches = Attendance::with('employee:id,nombre,puesto')
            ->whereDate('checked_at', today())
            ->orderBy('checked_at')
            ->get();

        $attendanceByEmp = [];
        foreach ($todayPunches as $p) {
            $eid = (int) $p->employee_id;
            if (!isset($attendanceByEmp[$eid])) {
                $attendanceByEmp[$eid] = [
                    'employee_id' => $eid,
                    'nombre' => $p->employee?->nombre ?? 'Empleado',
                    'puesto' => $p->employee?->puesto ?? '',
                    'entrada' => null,
                    'ultimo_tipo' => Attendance::TIPOS[$p->tipo] ?? $p->tipo,
                    'ultima_hora' => $p->checked_at->format('H:i'),
                    'es_retardo' => false,
                    'minutos_retardo' => 0,
                    'foto_path' => $p->foto_path,
                ];
            }
            if ($p->tipo === Attendance::TIPO_ENTRADA && $attendanceByEmp[$eid]['entrada'] === null) {
                $attendanceByEmp[$eid]['entrada'] = $p->checked_at->format('H:i');
                $attendanceByEmp[$eid]['es_retardo'] = (bool) $p->es_retardo;
                $attendanceByEmp[$eid]['minutos_retardo'] = (int) $p->minutos_retardo;
            }
            $attendanceByEmp[$eid]['ultimo_tipo'] = Attendance::TIPOS[$p->tipo] ?? $p->tipo;
            $attendanceByEmp[$eid]['ultima_hora'] = $p->checked_at->format('H:i');
            if ($p->foto_path) {
                $attendanceByEmp[$eid]['foto_path'] = $p->foto_path;
            }
        }
        $todayAttendanceList = array_values($attendanceByEmp);

        $checadorStats = [
            'empleados_activos' => $activeEmployeesCount,
            'presentes_hoy' => count($todayAttendanceList),
            'retardos_hoy' => count(array_filter($todayAttendanceList, static fn (array $r): bool => $r['es_retardo'])),
        ];

        $clientsList = $allClients->map(static fn (Client $c): array => [
            'id' => $c->id,
            'clave' => $c->clave,
            'razon_social' => $c->razon_social,
            'rfc' => $c->rfc,
        ])->values();

        return Inertia::render('Dashboard', [
            'stats' => [
                'today_appointments' => $todayAppointments->count(),
                'total_clients' => $allClients->count(),
                'clients_without_banks' => $clientsWithoutBanks,
                'expedientes_completos_mes' => $expedientesCompletosMes,
                'periodo_actual' => $now->format('Y-m'),
            ],
            'financial' => $financial,
            'zenfi' => $zenfiStats,
            'terminals' => $terminalStats,
            'checador' => $checadorStats,
            'upcoming_payments' => $upcomingPayments,
            'today_attendance' => $todayAttendanceList,
            'today_appointments' => $todayAppointments,
            'today_route_url' => $todayRouteUrl,
            'clients_list' => $clientsList,
        ]);
    }

    /**
     * Genera resumen con IA (Groq) de bancos y documentos faltantes buscando por clave de afiliado.
     */
    public function affiliateAiSummary(Request $request, AiSummaryService $aiService): JsonResponse
    {
        $validated = $request->validate([
            'clave' => 'required|string|max:50',
        ]);

        $rawClave = trim($validated['clave']);
        $candidates = [$rawClave];
        if (preg_match('/^\d+$/', $rawClave)) {
            $candidates[] = str_pad($rawClave, 4, '0', STR_PAD_LEFT);
            $candidates[] = ltrim($rawClave, '0') ?: '0';
        }
        $candidates = array_values(array_unique($candidates));

        $client = Client::whereIn('clave', $candidates)->first();

        if (!$client) {
            return response()->json([
                'message' => "No se encontró ningún afiliado con la clave {$rawClave}.",
            ], 404);
        }

        return response()->json($aiService->analyzeAffiliateStatus($client));
    }

    private function resolveBankCategory(array $item): string
    {
        if (!empty($item['categoria'])) {
            return (string) $item['categoria'];
        }
        return !empty($item['tiene_tdc']) ? 'tdc' : 'debito';
    }

    private function toFloat(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        $clean = preg_replace('/[^0-9.\-]/', '', (string) $value);
        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    private function daysUntilDayOfMonth(int $targetDay, \Carbon\Carbon $now): int
    {
        $today = $now->copy()->startOfDay();
        $daysThisMonth = $today->daysInMonth;
        $candidate = $today->copy()->day(min($targetDay, $daysThisMonth));

        if ($candidate->lessThan($today)) {
            $nextMonth = $today->copy()->addMonthNoOverflow();
            $candidate = $nextMonth->day(min($targetDay, $nextMonth->daysInMonth));
        }

        return (int) $today->diffInDays($candidate);
    }
}
