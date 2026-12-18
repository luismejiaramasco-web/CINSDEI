<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $today = now()->toDateString();
        $range = (string) $request->input('range', 'hoy');

        $fechaInicio = (string) $request->input('fecha_inicio', '');
        $fechaFin = (string) $request->input('fecha_fin', '');

        if ($fechaInicio === '' && $fechaFin === '') {
            if ($range === 'hoy') {
                $fechaInicio = $today;
                $fechaFin = $today;
            } elseif ($range === 'ayer') {
                $ayer = now()->subDay()->toDateString();
                $fechaInicio = $ayer;
                $fechaFin = $ayer;
            } elseif ($range === '7dias') {
                $fechaInicio = now()->subDays(6)->toDateString();
                $fechaFin = $today;
            }
        } else {
            $range = 'custom';
        }

        $userId = $request->input('user_id');
        $module = trim((string) $request->input('module', ''));
        $search = trim((string) $request->input('search', ''));

        $baseQuery = $this->buildFilteredQuery($fechaInicio, $fechaFin, $userId, $module, $search);

        $logs = (clone $baseQuery)
            ->with([
                'user:id,name,foto_path',
                'client:id,clave,razon_social',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        // Resumen por usuario en el periodo filtrado
        $perUser = (clone $baseQuery)
            ->selectRaw('user_name, COUNT(*) as total')
            ->groupBy('user_name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $totalMovimientos = (clone $baseQuery)->count();
        $hoyCount = ActivityLog::whereDate('created_at', $today)->count();

        $modules = ActivityLog::query()
            ->select('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->values()
            ->all();

        $users = User::select('id', 'name', 'rol')
            ->orderBy('name')
            ->get();

        return Inertia::render('Audit/Index', [
            'logs' => $logs,
            'users' => $users,
            'modules' => $modules,
            'perUser' => $perUser,
            'summary' => [
                'total_filtrado' => $totalMovimientos,
                'total_hoy' => $hoyCount,
                'usuarios_activos' => $perUser->count(),
            ],
            'filters' => [
                'range' => $range,
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'user_id' => $userId ? (string) $userId : '',
                'module' => $module,
                'search' => $search,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $fechaInicio = (string) $request->input('fecha_inicio', '');
        $fechaFin = (string) $request->input('fecha_fin', '');
        $userId = $request->input('user_id');
        $module = trim((string) $request->input('module', ''));
        $search = trim((string) $request->input('search', ''));

        $rows = $this->buildFilteredQuery($fechaInicio, $fechaFin, $userId, $module, $search)
            ->with('client:id,clave,razon_social')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5000)
            ->get();

        $fileName = 'bitacora_cinsdei_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Fecha y Hora', 'Usuario', 'Módulo', 'Acción', 'Afiliado', 'Descripción', 'Archivos / Campos', 'IP']);

            foreach ($rows as $row) {
                $details = is_array($row->details) ? $row->details : [];
                $extra = [];
                if (!empty($details['files'])) {
                    $extra[] = 'Archivos: ' . implode(', ', (array) $details['files']);
                }
                if (!empty($details['changed_fields'])) {
                    $extra[] = 'Campos: ' . implode(', ', (array) $details['changed_fields']);
                }
                $afiliado = $row->client
                    ? trim(($row->client->clave ? $row->client->clave . ' ' : '') . $row->client->razon_social)
                    : '';

                fputcsv($out, [
                    $row->created_at?->format('Y-m-d H:i:s'),
                    $row->user_name,
                    $row->module,
                    $row->action,
                    $afiliado,
                    $row->description,
                    implode(' | ', $extra),
                    $row->ip_address ?? '',
                ]);
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function buildFilteredQuery(string $fechaInicio, string $fechaFin, mixed $userId, string $module, string $search)
    {
        return ActivityLog::query()
            ->when($fechaInicio !== '', fn ($q) => $q->whereDate('created_at', '>=', $fechaInicio))
            ->when($fechaFin !== '', fn ($q) => $q->whereDate('created_at', '<=', $fechaFin))
            ->when($userId, fn ($q) => $q->where('user_id', (int) $userId))
            ->when($module !== '', fn ($q) => $q->where('module', $module))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('user_name', 'like', "%{$search}%")
                        ->orWhere('module', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%");
                });
            });
    }
}
