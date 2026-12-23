<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChecadorController extends Controller
{
    private const KIOSK_COOKIE = 'cinsdei_kiosk_token';

    /**
     * Panel de administración de Asistencias y Personal del Reloj Checador.
     */
    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request);

        $fechaInicio = $request->input('fecha_inicio') ?: now()->toDateString();
        $fechaFin = $request->input('fecha_fin') ?: now()->toDateString();
        $employeeId = $request->input('employee_id');
        $semanaRef = $request->input('semana') ?: now()->toDateString();
        $weekStart = Carbon::parse($semanaRef)->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

        $employees = Employee::orderByDesc('activo')
            ->orderBy('nombre')
            ->get();

        $query = Attendance::with('employee:id,nombre,puesto')
            ->whereBetween('checked_at', [
                Carbon::parse($fechaInicio)->startOfDay(),
                Carbon::parse($fechaFin)->endOfDay(),
            ])
            ->orderByDesc('checked_at');

        if ($employeeId !== null && $employeeId !== '') {
            $query->where('employee_id', (int) $employeeId);
        }

        $attendances = $query->get();
        $resumenDiario = $this->buildDailySummary($attendances);

        $weekAttendances = Attendance::with('employee:id,nombre,puesto')
            ->whereBetween('checked_at', [
                $weekStart->copy()->startOfDay(),
                $weekEnd->copy()->endOfDay(),
            ])
            ->when($employeeId !== null && $employeeId !== '', fn ($q) => $q->where('employee_id', (int) $employeeId))
            ->orderBy('checked_at')
            ->get();

        $reporteSemanal = $this->buildWeeklyReport(
            $employees,
            $this->buildDailySummary($weekAttendances),
            $weekStart,
            $weekEnd,
            $employeeId !== null && $employeeId !== '' ? (int) $employeeId : null
        );

        $kioskToken = $this->resolveKioskToken();

        return Inertia::render('Checador/Index', [
            'employees' => $employees,
            'attendances' => $attendances->map(static fn (Attendance $a): array => [
                'id' => $a->id,
                'employee_id' => $a->employee_id,
                'empleado' => $a->employee?->nombre ?? 'Eliminado',
                'puesto' => $a->employee?->puesto ?? '',
                'tipo' => $a->tipo,
                'tipo_label' => Attendance::TIPOS[$a->tipo] ?? $a->tipo,
                'fecha' => $a->checked_at->format('Y-m-d'),
                'hora' => $a->checked_at->format('H:i:s'),
                'foto_path' => $a->foto_path,
                'notas' => $a->notas,
                'es_retardo' => (bool) $a->es_retardo,
                'minutos_retardo' => (int) $a->minutos_retardo,
            ])->values(),
            'resumenDiario' => $resumenDiario,
            'reporteSemanal' => $reporteSemanal,
            'filters' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'employee_id' => $employeeId ? (string) $employeeId : '',
                'semana' => $weekStart->format('Y-m-d'),
            ],
            'kioskUrl' => route('checador.kiosk', ['k' => $kioskToken]),
            'tipos' => Attendance::TIPOS,
        ]);
    }

    /**
     * Agrupa checadas por día/empleado y calcula minutos brutos, comida y netos.
     *
     * @param \Illuminate\Support\Collection<int, Attendance> $attendances
     * @return list<array<string, mixed>>
     */
    private function buildDailySummary(\Illuminate\Support\Collection $attendances): array
    {
        $dailyGroups = [];
        foreach ($attendances->sortBy('checked_at') as $att) {
            $day = $att->checked_at->format('Y-m-d');
            $key = $day . '_' . $att->employee_id;
            if (!isset($dailyGroups[$key])) {
                $dailyGroups[$key] = [
                    'key' => $key,
                    'fecha' => $day,
                    'employee_id' => $att->employee_id,
                    'empleado' => $att->employee?->nombre ?? 'Eliminado',
                    'puesto' => $att->employee?->puesto ?? '',
                    'entrada' => null,
                    'comida_inicio' => null,
                    'comida_fin' => null,
                    'salida' => null,
                    'es_retardo' => false,
                    'minutos_retardo' => 0,
                    'fotos' => [],
                    '_entrada_dt' => null,
                    '_ci_dt' => null,
                    '_cf_dt' => null,
                    '_salida_dt' => null,
                ];
            }

            $hora = $att->checked_at->format('H:i');
            if ($att->tipo === Attendance::TIPO_ENTRADA && $dailyGroups[$key]['entrada'] === null) {
                $dailyGroups[$key]['entrada'] = $hora;
                $dailyGroups[$key]['_entrada_dt'] = $att->checked_at;
                $dailyGroups[$key]['es_retardo'] = (bool) $att->es_retardo;
                $dailyGroups[$key]['minutos_retardo'] = (int) $att->minutos_retardo;
            } elseif ($att->tipo === Attendance::TIPO_COMIDA_INICIO && $dailyGroups[$key]['comida_inicio'] === null) {
                $dailyGroups[$key]['comida_inicio'] = $hora;
                $dailyGroups[$key]['_ci_dt'] = $att->checked_at;
            } elseif ($att->tipo === Attendance::TIPO_COMIDA_FIN && $dailyGroups[$key]['comida_fin'] === null) {
                $dailyGroups[$key]['comida_fin'] = $hora;
                $dailyGroups[$key]['_cf_dt'] = $att->checked_at;
            } elseif ($att->tipo === Attendance::TIPO_SALIDA) {
                $dailyGroups[$key]['salida'] = $hora;
                $dailyGroups[$key]['_salida_dt'] = $att->checked_at;
            }

            if ($att->foto_path) {
                $dailyGroups[$key]['fotos'][] = [
                    'id' => $att->id,
                    'tipo' => Attendance::TIPOS[$att->tipo] ?? $att->tipo,
                    'hora' => $hora,
                    'path' => $att->foto_path,
                ];
            }
        }

        $resumenDiario = [];
        foreach ($dailyGroups as $g) {
            $grossMinutes = null;
            $lunchMinutes = 0;
            $netMinutes = null;

            if ($g['_ci_dt'] && $g['_cf_dt'] && $g['_cf_dt']->greaterThan($g['_ci_dt'])) {
                $lunchMinutes = (int) $g['_ci_dt']->diffInMinutes($g['_cf_dt']);
            }

            if ($g['_entrada_dt'] && $g['_salida_dt'] && $g['_salida_dt']->greaterThan($g['_entrada_dt'])) {
                $grossMinutes = (int) $g['_entrada_dt']->diffInMinutes($g['_salida_dt']);
                $lunchMinutes = min($lunchMinutes, $grossMinutes);
                $netMinutes = max(0, $grossMinutes - $lunchMinutes);
            }

            unset($g['_entrada_dt'], $g['_ci_dt'], $g['_cf_dt'], $g['_salida_dt']);
            $g['minutos_brutos'] = $grossMinutes;
            $g['minutos_comida'] = $lunchMinutes;
            $g['minutos_netos'] = $netMinutes;
            $g['horas_netas'] = $netMinutes !== null ? $this->formatMinutes($netMinutes) : null;
            $g['incompleta'] = $g['entrada'] !== null && $netMinutes === null;
            $resumenDiario[] = $g;
        }

        usort($resumenDiario, static fn (array $a, array $b): int => strcmp($b['fecha'], $a['fecha']) ?: strcmp($a['empleado'], $b['empleado']));

        return $resumenDiario;
    }

    /**
     * Construye el reporte semanal (Lun–Dom) de horas trabajadas por empleado:
     * Entrada -> Salida menos tiempo de comida.
     *
     * @param \Illuminate\Support\Collection<int, Employee> $employees
     * @param list<array<string, mixed>> $dailySummary
     * @return array<string, mixed>
     */
    private function buildWeeklyReport(
        \Illuminate\Support\Collection $employees,
        array $dailySummary,
        Carbon $weekStart,
        Carbon $weekEnd,
        ?int $employeeFilterId = null
    ): array {
        $dayLabels = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $weekStart->copy()->addDays($i);
            $days[] = [
                'fecha' => $d->format('Y-m-d'),
                'dia' => $dayLabels[$i],
                'etiqueta' => $dayLabels[$i] . ' ' . $d->format('d/m'),
            ];
        }

        $dailyByEmp = [];
        foreach ($dailySummary as $row) {
            $dailyByEmp[$row['employee_id']][$row['fecha']] = $row;
        }

        $targetEmployees = $employees->filter(static function (Employee $emp) use ($employeeFilterId, $dailyByEmp): bool {
            if ($employeeFilterId !== null) {
                return $emp->id === $employeeFilterId;
            }
            return (bool) $emp->activo || isset($dailyByEmp[$emp->id]);
        })->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)->values();

        $rows = [];
        $teamGross = 0;
        $teamLunch = 0;
        $teamNet = 0;

        foreach ($targetEmployees as $emp) {
            $empDays = [];
            $grossMins = 0;
            $lunchMins = 0;
            $netMins = 0;
            $diasTrabajados = 0;
            $diasIncompletos = 0;
            $retardos = 0;

            foreach ($days as $dayInfo) {
                $f = $dayInfo['fecha'];
                $d = $dailyByEmp[$emp->id][$f] ?? null;
                if ($d) {
                    if ($d['entrada'] !== null || $d['salida'] !== null) {
                        $diasTrabajados++;
                    }
                    if (!empty($d['incompleta'])) {
                        $diasIncompletos++;
                    }
                    if (!empty($d['es_retardo'])) {
                        $retardos++;
                    }
                    if ($d['minutos_brutos'] !== null) {
                        $grossMins += (int) $d['minutos_brutos'];
                        $lunchMins += (int) $d['minutos_comida'];
                        $netMins += (int) $d['minutos_netos'];
                    }
                    $empDays[$f] = [
                        'entrada' => $d['entrada'],
                        'salida' => $d['salida'],
                        'comida_inicio' => $d['comida_inicio'],
                        'comida_fin' => $d['comida_fin'],
                        'minutos_comida' => (int) $d['minutos_comida'],
                        'minutos_netos' => $d['minutos_netos'],
                        'horas_netas' => $d['horas_netas'],
                        'incompleta' => (bool) $d['incompleta'],
                        'es_retardo' => (bool) $d['es_retardo'],
                    ];
                } else {
                    $empDays[$f] = null;
                }
            }

            $teamGross += $grossMins;
            $teamLunch += $lunchMins;
            $teamNet += $netMins;

            $rows[] = [
                'employee_id' => $emp->id,
                'empleado' => $emp->nombre,
                'puesto' => $emp->puesto ?? '',
                'activo' => (bool) $emp->activo,
                'dias' => $empDays,
                'dias_trabajados' => $diasTrabajados,
                'dias_incompletos' => $diasIncompletos,
                'retardos' => $retardos,
                'minutos_brutos' => $grossMins,
                'horas_brutas' => $this->formatMinutes($grossMins),
                'minutos_comida' => $lunchMins,
                'horas_comida' => $this->formatMinutes($lunchMins),
                'minutos_netos' => $netMins,
                'horas_netas' => $this->formatMinutes($netMins),
                'horas_decimal' => round($netMins / 60, 2),
            ];
        }

        return [
            'semana_inicio' => $weekStart->format('Y-m-d'),
            'semana_fin' => $weekEnd->format('Y-m-d'),
            'semana_anterior' => $weekStart->copy()->subWeek()->format('Y-m-d'),
            'semana_siguiente' => $weekStart->copy()->addWeek()->format('Y-m-d'),
            'dias' => $days,
            'empleados' => $rows,
            'totales' => [
                'horas_brutas' => $this->formatMinutes($teamGross),
                'horas_comida' => $this->formatMinutes($teamLunch),
                'horas_netas' => $this->formatMinutes($teamNet),
                'horas_decimal' => round($teamNet / 60, 2),
            ],
        ];
    }

    private function formatMinutes(int $minutes): string
    {
        $minutes = max(0, $minutes);
        return sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'puesto' => 'nullable|string|max:120',
            'pin' => 'required|digits:4|unique:employees,pin',
            'hora_entrada' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'tolerancia_minutos' => 'nullable|integer|min:0|max:120',
            'activo' => 'nullable|boolean',
        ]);

        Employee::create([
            'nombre' => trim($validated['nombre']),
            'puesto' => isset($validated['puesto']) ? trim((string) $validated['puesto']) : null,
            'pin' => $validated['pin'],
            'hora_entrada' => $validated['hora_entrada'] ?: null,
            'tolerancia_minutos' => (int) ($validated['tolerancia_minutos'] ?? 10),
            'activo' => array_key_exists('activo', $validated) ? (bool) $validated['activo'] : true,
        ]);

        return redirect()->back()->with('success', 'Empleado registrado en el reloj checador.');
    }

    public function updateEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'puesto' => 'nullable|string|max:120',
            'pin' => 'required|digits:4|unique:employees,pin,' . $employee->id,
            'hora_entrada' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'tolerancia_minutos' => 'nullable|integer|min:0|max:120',
            'activo' => 'nullable|boolean',
        ]);

        $employee->update([
            'nombre' => trim($validated['nombre']),
            'puesto' => isset($validated['puesto']) ? trim((string) $validated['puesto']) : null,
            'pin' => $validated['pin'],
            'hora_entrada' => $validated['hora_entrada'] ?: null,
            'tolerancia_minutos' => (int) ($validated['tolerancia_minutos'] ?? 10),
            'activo' => array_key_exists('activo', $validated) ? (bool) $validated['activo'] : $employee->activo,
        ]);

        return redirect()->back()->with('success', 'Datos del empleado actualizados.');
    }

    public function destroyEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $disk = Storage::disk('public');
        foreach ($employee->attendances()->whereNotNull('foto_path')->pluck('foto_path') as $path) {
            $disk->delete((string) $path);
        }

        $employee->delete();

        return redirect()->back()->with('success', 'Empleado eliminado del reloj checador.');
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'tipo' => 'required|string|in:' . implode(',', array_keys(Attendance::TIPOS)),
            'fecha' => 'required|date_format:Y-m-d',
            'hora' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'notas' => 'nullable|string|max:255',
        ]);

        $employee = Employee::findOrFail((int) $validated['employee_id']);
        $hora = strlen($validated['hora']) === 5 ? $validated['hora'] . ':00' : $validated['hora'];
        $checkedAt = Carbon::parse($validated['fecha'] . ' ' . $hora);

        $esRetardo = false;
        $minutosRetardo = 0;
        if ($validated['tipo'] === Attendance::TIPO_ENTRADA && !empty($employee->hora_entrada)) {
            $alreadyHasEntrada = $employee->attendances()
                ->where('tipo', Attendance::TIPO_ENTRADA)
                ->whereDate('checked_at', $checkedAt->toDateString())
                ->exists();

            if (!$alreadyHasEntrada) {
                $scheduled = Carbon::parse($checkedAt->toDateString() . ' ' . $employee->hora_entrada);
                $limit = $scheduled->copy()->addMinutes((int) $employee->tolerancia_minutos);
                if ($checkedAt->greaterThan($limit)) {
                    $esRetardo = true;
                    $minutosRetardo = (int) floor($scheduled->diffInMinutes($checkedAt));
                }
            }
        }

        $nota = trim((string) ($validated['notas'] ?? ''));
        $notaFinal = $nota !== '' ? "Manual: {$nota}" : 'Registro manual';

        $employee->attendances()->create([
            'tipo' => $validated['tipo'],
            'checked_at' => $checkedAt,
            'foto_path' => null,
            'es_retardo' => $esRetardo,
            'minutos_retardo' => $minutosRetardo,
            'notas' => mb_substr($notaFinal, 0, 255),
        ]);

        return redirect()->back()->with('success', 'Checada agregada correctamente.');
    }

    public function destroyAttendance(Request $request, Attendance $attendance): RedirectResponse
    {
        $this->authorizeAdmin($request);

        if ($attendance->foto_path) {
            Storage::disk('public')->delete($attendance->foto_path);
        }

        $attendance->delete();

        return redirect()->back()->with('success', 'Registro de asistencia eliminado.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorizeAdmin($request);

        $employeeId = $request->input('employee_id');

        if ($request->input('tipo') === 'semanal') {
            $semanaRef = $request->input('semana') ?: now()->toDateString();
            $weekStart = Carbon::parse($semanaRef)->startOfWeek(Carbon::MONDAY);
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

            $employees = Employee::orderByDesc('activo')->orderBy('nombre')->get();
            $weekAttendances = Attendance::with('employee:id,nombre,puesto')
                ->whereBetween('checked_at', [$weekStart->copy()->startOfDay(), $weekEnd->copy()->endOfDay()])
                ->when($employeeId !== null && $employeeId !== '', fn ($q) => $q->where('employee_id', (int) $employeeId))
                ->orderBy('checked_at')
                ->get();

            $report = $this->buildWeeklyReport(
                $employees,
                $this->buildDailySummary($weekAttendances),
                $weekStart,
                $weekEnd,
                $employeeId !== null && $employeeId !== '' ? (int) $employeeId : null
            );

            $fileName = "reporte_semanal_{$report['semana_inicio']}_a_{$report['semana_fin']}.csv";

            return response()->streamDownload(static function () use ($report): void {
                $out = fopen('php://output', 'w');
                if ($out === false) {
                    return;
                }
                fwrite($out, "\xEF\xBB\xBF");
                $headers = ['Empleado', 'Puesto'];
                foreach ($report['dias'] as $d) {
                    $headers[] = $d['etiqueta'];
                }
                array_push($headers, 'Días Trabajados', 'Horas Brutas', 'Descuento Comida', 'Horas Netas Semana', 'Horas Decimal', 'Retardos', 'Jornadas Incompletas');
                fputcsv($out, $headers);

                foreach ($report['empleados'] as $emp) {
                    $line = [$emp['empleado'], $emp['puesto']];
                    foreach ($report['dias'] as $d) {
                        $cell = $emp['dias'][$d['fecha']] ?? null;
                        $line[] = $cell ? ($cell['horas_netas'] ?? ($cell['incompleta'] ? 'Sin salida' : '—')) : '—';
                    }
                    array_push(
                        $line,
                        $emp['dias_trabajados'],
                        $emp['horas_brutas'],
                        $emp['horas_comida'],
                        $emp['horas_netas'],
                        number_format((float) $emp['horas_decimal'], 2, '.', ''),
                        $emp['retardos'],
                        $emp['dias_incompletos']
                    );
                    fputcsv($out, $line);
                }
                fclose($out);
            }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $fechaInicio = $request->input('fecha_inicio') ?: now()->toDateString();
        $fechaFin = $request->input('fecha_fin') ?: now()->toDateString();

        $query = Attendance::with('employee:id,nombre,puesto')
            ->whereBetween('checked_at', [
                Carbon::parse($fechaInicio)->startOfDay(),
                Carbon::parse($fechaFin)->endOfDay(),
            ])
            ->orderBy('checked_at');

        if ($employeeId !== null && $employeeId !== '') {
            $query->where('employee_id', (int) $employeeId);
        }

        $rows = $query->get();
        $fileName = "asistencias_{$fechaInicio}_a_{$fechaFin}.csv";

        return response()->streamDownload(static function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            // BOM UTF-8 para abrir acentos correctamente en Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Fecha', 'Hora', 'Empleado', 'Puesto', 'Tipo', 'Retardo', 'Minutos Retardo']);
            foreach ($rows as $a) {
                fputcsv($out, [
                    $a->checked_at->format('Y-m-d'),
                    $a->checked_at->format('H:i:s'),
                    $a->employee?->nombre ?? 'Eliminado',
                    $a->employee?->puesto ?? '',
                    Attendance::TIPOS[$a->tipo] ?? $a->tipo,
                    $a->es_retardo ? 'SI' : 'NO',
                    $a->minutos_retardo,
                ]);
            }
            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Modo Kiosco a pantalla completa para la Tablet (aislado del resto del sistema).
     */
    public function kiosk(Request $request): Response
    {
        $token = $this->resolveKioskToken();
        $provided = (string) ($request->query('k') ?: $request->cookie(self::KIOSK_COOKIE, ''));
        $isLoggedIn = Auth::check();

        if (!$isLoggedIn && !hash_equals($token, $provided)) {
            abort(403, 'Enlace de tablet inválido. Abre el reloj checador desde el enlace autorizado en el panel.');
        }

        // Persistir autorización en la tablet por 1 año (HttpOnly) para que funcione aunque se instale en inicio
        Cookie::queue(cookie(self::KIOSK_COOKIE, $token, 60 * 24 * 365, '/checador', null, $request->isSecure(), true, false, 'Lax'));

        $company = Company::whereNotNull('logo_path')->latest()->first() ?? Company::first();
        $companyLogo = ($company && $company->logo_path) ? '/storage/' . $company->logo_path : '/logo.png';

        return Inertia::render('Checador/Kiosk', [
            'serverTimeIso' => now()->toIso8601String(),
            'kioskToken' => $token,
            'tipos' => Attendance::TIPOS,
            'companyLogo' => $companyLogo,
            'companyName' => $company?->nombre ?: 'CINSDEI',
        ]);
    }

    /**
     * Valida PIN de 4 dígitos y devuelve el empleado + checadas de hoy + tipo sugerido.
     */
    public function lookupPin(Request $request): JsonResponse
    {
        $this->authorizeKiosk($request);

        $validated = $request->validate([
            'pin' => 'required|digits:4',
        ]);

        $employee = Employee::where('pin', $validated['pin'])->where('activo', true)->first();
        if (!$employee) {
            return response()->json([
                'message' => 'PIN no encontrado o empleado inactivo.',
            ], 404);
        }

        $todayPunches = $employee->attendances()
            ->whereDate('checked_at', now()->toDateString())
            ->orderBy('checked_at')
            ->get();

        $lastTipo = $todayPunches->last()?->tipo;
        $nextTipo = match ($lastTipo) {
            null, Attendance::TIPO_SALIDA => Attendance::TIPO_ENTRADA,
            Attendance::TIPO_ENTRADA => Attendance::TIPO_COMIDA_INICIO,
            Attendance::TIPO_COMIDA_INICIO => Attendance::TIPO_COMIDA_FIN,
            Attendance::TIPO_COMIDA_FIN => Attendance::TIPO_SALIDA,
            default => Attendance::TIPO_ENTRADA,
        };

        return response()->json([
            'employee' => [
                'id' => $employee->id,
                'nombre' => $employee->nombre,
                'puesto' => $employee->puesto,
                'hora_entrada' => $employee->hora_entrada,
            ],
            'siguiente_tipo' => $nextTipo,
            'hoy' => $todayPunches->map(static fn (Attendance $a): array => [
                'tipo' => $a->tipo,
                'tipo_label' => Attendance::TIPOS[$a->tipo] ?? $a->tipo,
                'hora' => $a->checked_at->format('H:i'),
                'es_retardo' => (bool) $a->es_retardo,
            ])->values(),
            'server_time_iso' => now()->toIso8601String(),
        ]);
    }

    /**
     * Registra la asistencia con hora oficial del servidor y fotografía capturada por la tablet.
     */
    public function checkIn(Request $request): JsonResponse
    {
        $this->authorizeKiosk($request);

        $validated = $request->validate([
            'pin' => 'required|digits:4',
            'tipo' => 'required|string|in:' . implode(',', array_keys(Attendance::TIPOS)),
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $employee = Employee::where('pin', $validated['pin'])->where('activo', true)->first();
        if (!$employee) {
            return response()->json(['message' => 'PIN inválido o empleado inactivo.'], 404);
        }

        $now = now();
        $tipo = $validated['tipo'];

        // Evitar doble registro accidental por doble toque en la tablet (< 60 segundos)
        $recentDuplicate = $employee->attendances()
            ->where('tipo', $tipo)
            ->where('checked_at', '>=', $now->copy()->subSeconds(60))
            ->exists();

        if ($recentDuplicate) {
            return response()->json([
                'message' => 'Ya registraste esta checada hace menos de un minuto.',
            ], 422);
        }

        // Calcular retardo únicamente en la primera Entrada del día si tiene hora_entrada asignada
        $esRetardo = false;
        $minutosRetardo = 0;
        if ($tipo === Attendance::TIPO_ENTRADA && !empty($employee->hora_entrada)) {
            $alreadyHasEntradaToday = $employee->attendances()
                ->where('tipo', Attendance::TIPO_ENTRADA)
                ->whereDate('checked_at', $now->toDateString())
                ->exists();

            if (!$alreadyHasEntradaToday) {
                $scheduled = Carbon::parse($now->toDateString() . ' ' . $employee->hora_entrada);
                $limit = $scheduled->copy()->addMinutes((int) $employee->tolerancia_minutos);
                if ($now->greaterThan($limit)) {
                    $esRetardo = true;
                    $minutosRetardo = (int) floor($scheduled->diffInMinutes($now));
                }
            }
        }

        $folder = 'asistencias/' . $now->format('Y-m');
        $fileName = sprintf('%d_%s_%s.jpg', $employee->id, $tipo, $now->format('Ymd_His'));
        $fotoPath = $request->file('foto')->storeAs($folder, $fileName, 'public');

        $attendance = $employee->attendances()->create([
            'tipo' => $tipo,
            'checked_at' => $now,
            'foto_path' => $fotoPath,
            'es_retardo' => $esRetardo,
            'minutos_retardo' => $minutosRetardo,
        ]);

        return response()->json([
            'ok' => true,
            'attendance' => [
                'id' => $attendance->id,
                'empleado' => $employee->nombre,
                'puesto' => $employee->puesto,
                'tipo' => $tipo,
                'tipo_label' => Attendance::TIPOS[$tipo] ?? $tipo,
                'hora' => $now->format('H:i:s'),
                'fecha' => $now->format('d/m/Y'),
                'foto_url' => '/storage/' . $fotoPath,
                'es_retardo' => $esRetardo,
                'minutos_retardo' => $minutosRetardo,
            ],
        ], 201);
    }

    private function authorizeAdmin(Request $request): void
    {
        if (!$request->user()) {
            abort(403, 'Debes iniciar sesión para gestionar el reloj checador.');
        }
    }

    private function authorizeKiosk(Request $request): void
    {
        // Rutas POST del kiosco sin CSRF: exigir siempre el token explícito (nunca cookies ambientales)
        $expected = $this->resolveKioskToken();
        $provided = (string) (
            $request->header('X-Kiosk-Token')
            ?: $request->input('kiosk_token', '')
        );
        if (!hash_equals($expected, $provided)) {
            abort(403, 'Dispositivo no autorizado para el reloj checador.');
        }
    }

    private function resolveKioskToken(): string
    {
        $configured = trim((string) env('CHECADOR_TOKEN', ''));
        if ($configured !== '') {
            return $configured;
        }
        return substr(hash_hmac('sha256', 'cinsdei-kiosk-token', (string) config('app.key')), 0, 20);
    }
}
