<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RecordActivityMiddleware
{
    private const IGNORED_ROUTES = [
        'checador.lookup',
        'checador.checkin',
        'push.subscribe',
    ];

    private const LOGGED_GET_ROUTES = [
        'clients.documents.zip',
        'clients.sat-credentials.download',
        'asistencias.export',
        'audit.export',
    ];

    private const SENSITIVE_FIELDS = [
        'password',
        'password_confirmation',
        'current_password',
        'fiel_password',
        'csd_password',
        '_token',
        '_method',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $method = strtoupper($request->method());
        $route = $request->route();
        $routeName = (string) ($route?->getName() ?? '');
        if ($routeName === '' && $method === 'POST' && $request->is('login')) {
            $routeName = 'login';
        }

        $shouldTrack = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || in_array($routeName, self::LOGGED_GET_ROUTES, true);

        if (!$shouldTrack || in_array($routeName, self::IGNORED_ROUTES, true)) {
            return $next($request);
        }

        $userBefore = $request->user();
        $clientBefore = $this->resolveClient($request);
        $beforeAttrs = ($clientBefore && $routeName === 'clients.update')
            ? $clientBefore->getAttributes()
            : null;
        $targetSnapshot = $this->captureDeleteSnapshot($request, $routeName);

        $response = $next($request);

        try {
            if (!Schema::hasTable('activity_logs')) {
                return $response;
            }

            // No registrar peticiones que fallaron o rebotaron por validación
            if ($response->getStatusCode() >= 400) {
                return $response;
            }
            if ($request->hasSession() && $request->session()->has('errors')) {
                return $response;
            }

            // En subida por bloques (hasta 5 GB), registrar una sola entrada al completarse el archivo
            if ($routeName === 'clients.bancos.contratos.chunk') {
                $payload = json_decode((string) $response->getContent(), true);
                if (!is_array($payload) || empty($payload['done'])) {
                    return $response;
                }
            }

            $user = $request->user() ?? $userBefore;
            if (!$user) {
                return $response;
            }

            $client = $clientBefore;
            if ($client && $routeName !== 'clients.destroy') {
                $client = Client::find($client->id) ?? $client;
            }

            $changedFields = [];
            if ($beforeAttrs !== null && $client) {
                $afterAttrs = $client->getAttributes();
                foreach ($afterAttrs as $k => $v) {
                    if (in_array($k, ['updated_at', 'created_at', 'fiel_password', 'csd_password'], true)) {
                        continue;
                    }
                    if (($beforeAttrs[$k] ?? null) !== $v) {
                        $changedFields[] = $k;
                    }
                }
            }

            $uploadedFiles = ($routeName === 'clients.bancos.contratos.chunk' && $request->filled('file_name'))
                ? [basename((string) $request->input('file_name'))]
                : $this->collectUploadedFileNames($request);

            [$module, $action, $description] = $this->describe(
                $request,
                $routeName,
                $method,
                $client,
                $changedFields,
                $uploadedFiles,
                $targetSnapshot
            );

            $details = array_filter([
                'route' => $routeName ?: null,
                'method' => $method,
                'path' => '/' . ltrim($request->path(), '/'),
                'changed_fields' => $changedFields ?: null,
                'files' => $uploadedFiles ?: null,
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'client_id' => ($client && $routeName !== 'clients.destroy') ? $client->id : null,
                'module' => $module,
                'action' => $action,
                'description' => mb_substr($description, 0, 500),
                'details' => $details ?: null,
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Nunca interrumpir la operación principal si falla el registro de bitácora
        }

        return $response;
    }

    private function resolveClient(Request $request): ?Client
    {
        $param = $request->route('client');
        if ($param instanceof Client) {
            return $param;
        }
        if (is_numeric($param)) {
            return Client::find((int) $param);
        }
        return null;
    }

    /**
     * Captura nombre del recurso antes de ser eliminado (para mostrar qué se borró).
     *
     * @return array<string, string>
     */
    private function captureDeleteSnapshot(Request $request, string $routeName): array
    {
        $snap = [];
        if ($doc = $request->route('document')) {
            $snap['document_name'] = (string) ($doc->file_name ?? $doc->document_type ?? '');
        }
        if ($targetUser = $request->route('user')) {
            if ($targetUser instanceof User) {
                $snap['user_name'] = "{$targetUser->name} ({$targetUser->email})";
            }
        }
        if ($emp = $request->route('employee')) {
            $snap['employee_name'] = (string) ($emp->nombre ?? '');
        }
        if ($term = $request->route('terminal')) {
            $snap['terminal_label'] = trim((string) (($term->folio ?? '') . ' ' . ($term->nombre_afiliado ?? '')));
        }
        if ($credit = $request->route('credit')) {
            $snap['credit_label'] = trim((string) (($credit->secuencia ?? '') . ' ' . ($credit->afiliado_nombre ?? '')));
        }
        if ($appt = $request->route('appointment')) {
            $snap['appointment_title'] = (string) ($appt->title ?? '');
        }
        if ($client = $this->resolveClient($request)) {
            $snap['client_label'] = $this->clientLabel($client);
            $bankIndex = $request->route('bankIndex');
            if ($bankIndex !== null && is_array($client->bancos)) {
                $bancos = array_values($client->bancos);
                $bank = $bancos[(int) $bankIndex] ?? null;
                if (is_array($bank)) {
                    $snap['bank_label'] = trim((string) (($bank['banco'] ?? 'Banco') . ' ' . ($bank['producto'] ?? '')));
                    $cIdx = $request->route('contractIndex');
                    if ($cIdx !== null && isset($bank['contratos'][(int) $cIdx]['name'])) {
                        $snap['contract_name'] = (string) $bank['contratos'][(int) $cIdx]['name'];
                    }
                }
            }
        }

        return $snap;
    }

    /**
     * @return list<string>
     */
    private function collectUploadedFileNames(Request $request): array
    {
        $names = [];
        $walk = static function ($item) use (&$walk, &$names): void {
            if ($item instanceof UploadedFile) {
                $names[] = $item->getClientOriginalName();
            } elseif (is_array($item)) {
                foreach ($item as $v) {
                    $walk($v);
                }
            }
        };
        $walk($request->allFiles());
        return array_values(array_unique(array_filter($names)));
    }

    private function clientLabel(?Client $client): string
    {
        if (!$client) {
            return 'afiliado';
        }
        $clave = trim((string) ($client->clave ?? ''));
        return trim(($clave !== '' ? "{$clave} " : '') . ($client->razon_social ?? ''));
    }

    /**
     * @param list<string> $changedFields
     * @param list<string> $files
     * @param array<string, string> $snap
     * @return array{0: string, 1: string, 2: string}
     */
    private function describe(
        Request $request,
        string $routeName,
        string $method,
        ?Client $client,
        array $changedFields,
        array $files,
        array $snap
    ): array {
        $cLabel = $snap['client_label'] ?? $this->clientLabel($client);
        $filesStr = $files ? implode(', ', array_slice($files, 0, 4)) . (count($files) > 4 ? ' (+' . (count($files) - 4) . ')' : '') : '';
        $bankLabel = $snap['bank_label'] ?? ('banco #' . ((int) $request->route('bankIndex') + 1));

        return match ($routeName) {
            'login' => ['Sesión', 'login', 'Inició sesión en CINSDEI'],
            'logout' => ['Sesión', 'logout', 'Cerró sesión'],
            'clients.store' => ['Afiliados', 'crear', 'Dio de alta al afiliado ' . trim((string) ($request->input('clave') ? $request->input('clave') . ' ' : '') . (string) $request->input('razon_social'))],
            'clients.update' => [
                'Afiliados',
                'editar',
                "Editó afiliado {$cLabel}" . ($changedFields ? ' (campos: ' . implode(', ', array_slice($changedFields, 0, 8)) . ')' : ''),
            ],
            'clients.destroy' => ['Afiliados', 'eliminar', "Eliminó afiliado {$cLabel}"],
            'clients.comments.store' => [
                'Afiliados',
                'comentar',
                "Agregó nota en {$cLabel}: " . mb_substr(trim((string) $request->input('content', '')), 0, 120) . ($filesStr ? " [Adjunto: {$filesStr}]" : ''),
            ],
            'clients.documents.store' => [
                'Expedientes',
                'subir',
                "Subió documento ({$request->input('document_type')}) en {$cLabel}" . ($filesStr ? ": {$filesStr}" : ''),
            ],
            'clients.documents.destroy' => [
                'Expedientes',
                'eliminar',
                "Eliminó documento del expediente de {$cLabel}" . (!empty($snap['document_name']) ? ": {$snap['document_name']}" : ''),
            ],
            'clients.documents.zip' => ['Expedientes', 'descargar', "Descargó expediente ZIP de {$cLabel}"],
            'clients.summary.generate' => ['Afiliados', 'analizar', "Generó resumen IA para {$cLabel}"],
            'dashboard.affiliate-summary' => ['Dashboard', 'analizar', 'Consultó diagnóstico IA para clave ' . strtoupper(trim((string) $request->input('clave')))],
            'clients.bancos.contratos.store', 'clients.bancos.contratos.chunk' => [
                'Contratos',
                'subir',
                "Subió contrato bancario ({$bankLabel}) en {$cLabel}" . ($filesStr ? ": {$filesStr}" : ''),
            ],
            'clients.bancos.contratos.destroy' => [
                'Contratos',
                'eliminar',
                "Eliminó contrato bancario ({$bankLabel}) en {$cLabel}" . (!empty($snap['contract_name']) ? ": {$snap['contract_name']}" : ''),
            ],
            'clients.bancos.verificacion.store' => [
                'Bancos',
                'subir',
                "Subió verificación de acceso banca ({$bankLabel} - Lista para depositar) en {$cLabel}" . ($filesStr ? ": {$filesStr}" : ''),
            ],
            'clients.bancos.verificacion.destroy' => [
                'Bancos',
                'eliminar',
                "Quitó verificación de acceso banca ({$bankLabel}) en {$cLabel}",
            ],
            'clients.sat-credentials.store' => [
                'SAT (FIEL/CSD)',
                'subir',
                'Actualizó ' . strtoupper((string) $request->route('type')) . " de {$cLabel}" . ($filesStr ? " ({$filesStr})" : ''),
            ],
            'clients.sat-credentials.download' => [
                'SAT (FIEL/CSD)',
                'descargar',
                'Descargó .' . strtolower((string) $request->route('fileKind')) . ' de ' . strtoupper((string) $request->route('type')) . " de {$cLabel}",
            ],
            'clients.sat-credentials.destroy' => [
                'SAT (FIEL/CSD)',
                'eliminar',
                'Eliminó ' . strtoupper((string) $request->route('type')) . " de {$cLabel}",
            ],
            'users.store' => ['Usuarios', 'crear', "Creó usuario {$request->input('name')} ({$request->input('email')}) con rol {$request->input('rol')}"],
            'users.update' => ['Usuarios', 'editar', 'Editó usuario y permisos de ' . ($snap['user_name'] ?? (string) $request->input('name'))],
            'users.toggle-active' => ['Usuarios', 'editar', 'Cambió estado activo/suspendido de ' . ($snap['user_name'] ?? 'usuario')],
            'users.destroy' => ['Usuarios', 'eliminar', 'Eliminó usuario ' . ($snap['user_name'] ?? '')],
            'concentrados.terminales.store' => ['Terminales MP', 'crear', 'Registró terminal MP ' . trim((string) $request->input('folio') . ' ' . (string) $request->input('nombre_afiliado'))],
            'concentrados.terminales.update' => ['Terminales MP', 'editar', 'Actualizó terminal MP ' . ($snap['terminal_label'] ?? '')],
            'concentrados.terminales.destroy' => ['Terminales MP', 'eliminar', 'Eliminó terminal MP ' . ($snap['terminal_label'] ?? '')],
            'concentrados.observaciones-financieras.update' => ['Observaciones Financieras', 'editar', 'Actualizó reporte Zenfi #' . $request->route('report')?->id],
            'concentrados.observaciones-financieras.upload-image' => [
                'Observaciones Financieras',
                'subir',
                'Subió capturas Zenfi' . ($filesStr ? ": {$filesStr}" : ''),
            ],
            'concentrados.observaciones-financieras.analyze' => ['Observaciones Financieras', 'analizar', 'Ejecutó análisis IA de reporte Zenfi'],
            'concentrados.creditos-automotrices.store' => ['Créditos Automotrices', 'crear', 'Registró crédito automotriz de ' . (string) $request->input('afiliado_nombre')],
            'concentrados.creditos-automotrices.update' => ['Créditos Automotrices', 'editar', 'Editó crédito automotriz ' . ($snap['credit_label'] ?? '')],
            'concentrados.creditos-automotrices.destroy' => ['Créditos Automotrices', 'eliminar', 'Eliminó crédito automotriz ' . ($snap['credit_label'] ?? '')],
            'asistencias.employees.store' => ['Reloj Checador', 'crear', 'Dio de alta empleado en checador: ' . (string) $request->input('nombre')],
            'asistencias.employees.update' => ['Reloj Checador', 'editar', 'Actualizó empleado de checador: ' . ($snap['employee_name'] ?? (string) $request->input('nombre'))],
            'asistencias.employees.destroy' => ['Reloj Checador', 'eliminar', 'Eliminó empleado de checador: ' . ($snap['employee_name'] ?? '')],
            'asistencias.store' => [
                'Reloj Checador',
                'crear',
                'Agregó checada manual (' . (string) $request->input('tipo') . ') el ' . (string) $request->input('fecha') . ' ' . (string) $request->input('hora'),
            ],
            'asistencias.destroy' => ['Reloj Checador', 'eliminar', 'Eliminó registro de asistencia'],
            'asistencias.export' => ['Reloj Checador', 'descargar', 'Exportó asistencias a CSV'],
            'agenda.store' => ['Agenda', 'crear', 'Creó cita en agenda: ' . (string) $request->input('title')],
            'agenda.update' => ['Agenda', 'editar', 'Actualizó cita en agenda: ' . ($snap['appointment_title'] ?? (string) $request->input('title'))],
            'agenda.destroy' => ['Agenda', 'eliminar', 'Eliminó cita de agenda: ' . ($snap['appointment_title'] ?? '')],
            'company.update' => ['Empresa', 'editar', 'Actualizó configuración de empresa'],
            'profile.update' => ['Perfil', 'editar', 'Actualizó su perfil de usuario'],
            'password.update' => ['Perfil', 'editar', 'Cambió su contraseña'],
            'audit.export' => ['Bitácora', 'descargar', 'Exportó la Bitácora de Actividad a CSV'],
            default => [
                'Sistema',
                strtolower($method),
                "Ejecutó {$method} /" . ltrim($request->path(), '/') . ($filesStr ? " ({$filesStr})" : ''),
            ],
        };
    }
}
