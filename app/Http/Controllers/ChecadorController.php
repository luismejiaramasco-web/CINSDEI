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

        // Resumen diario por empleado (Entrada, Comida, Salida, Horas Netas, Retardo)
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
            $netMinutes = null;
            if ($g['_entrada_dt'] && $g['_salida_dt'] && $g['_salida_dt']->greaterThan($g['_entrada_dt'])) {
                $totalMins = (int) $g['_entrada_dt']->diffInMinutes($g['_salida_dt']);
                if ($g['_ci_dt'] && $g['_cf_dt'] && $g['_cf_dt']->greaterThan($g['_ci_dt'])) {
                    $totalMins = max(0, $totalMins - (int) $g['_ci_dt']->diffInMinutes($g['_cf_dt']));
                }
                $netMinutes = $totalMins;
            }

            unset($g['_entrada_dt'], $g['_ci_dt'], $g['_cf_dt'], $g['_salida_dt']);
            $g['horas_netas'] = $netMinutes !== null
                ? sprintf('%dh %02dm', intdiv($netMinutes, 60), $netMinutes % 60)
                : null;
            $resumenDiario[] = $g;
        }

        usort($resumenDiario, static fn (array $a, array $b): int => strcmp($b['fecha'], $a['fecha']) ?: strcmp($a['empleado'], $b['empleado']));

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
                'es_retardo' => (bool) $a->es_retardo,
                'minutos_retardo' => (int) $a->minutos_retardo,
            ])->values(),
            'resumenDiario' => $resumenDiario,
            'filters' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'employee_id' => $employeeId ? (string) $employeeId : '',
            ],
            'kioskUrl' => route('checador.kiosk', ['k' => $kioskToken]),
            'tipos' => Attendance::TIPOS,
        ]);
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

        $fechaInicio = $request->input('fecha_inicio') ?: now()->toDateString();
        $fechaFin = $request->input('fecha_fin') ?: now()->toDateString();
        $employeeId = $request->input('employee_id');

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
        if (Auth::check()) {
            return;
        }
        $expected = $this->resolveKioskToken();
        $provided = (string) (
            $request->header('X-Kiosk-Token')
            ?: $request->input('kiosk_token')
            ?: $request->cookie(self::KIOSK_COOKIE, '')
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
