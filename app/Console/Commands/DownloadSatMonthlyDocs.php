<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\SatDownloadLog;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class DownloadSatMonthlyDocs extends Command
{
    protected $signature = 'sat:download-monthly
        {--client= : ID, clave o RFC de un afiliado específico}
        {--period= : Periodo YYYY-MM (por defecto mes actual CDMX)}
        {--only=all : Qué descargar: all, csf u opinion}
        {--force : Re-descargar incluso si ya existe PDF de este periodo}
        {--dry-run : Mostrar afiliados elegibles sin ejecutar Playwright}';

    protected $description = 'Descarga automáticamente del portal del SAT la CSF y Opinión 32-D usando e.firma (FIEL) vía Playwright headless.';

    public function handle(): int
    {
        $now = Carbon::now('America/Mexico_City');
        $period = (string) ($this->option('period') ?: $now->format('Y-m'));

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            $this->error("Periodo inválido '{$period}'. Usa formato YYYY-MM (ej. 2027-01).");
            return self::FAILURE;
        }

        $only = strtolower((string) $this->option('only'));
        $wantedDocs = match ($only) {
            'csf' => ['csf'],
            'opinion' => ['opinion'],
            default => ['csf', 'opinion'],
        };

        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');

        $query = Client::query()
            ->whereNotNull('fiel_cer_path')
            ->whereNotNull('fiel_key_path')
            ->whereNotNull('fiel_password')
            ->orderBy('clave');

        if ($filter = trim((string) $this->option('client'))) {
            $query->where(function ($q) use ($filter) {
                $q->where('clave', $filter)
                    ->orWhere('rfc', strtoupper($filter));
                if (ctype_digit($filter)) {
                    $q->orWhere('id', (int) $filter);
                }
            });
        }

        $clients = $query->get();

        if ($clients->isEmpty()) {
            $this->warn('No se encontraron afiliados con credenciales e.firma (FIEL) completas.');
            return self::SUCCESS;
        }

        $pythonBin = (string) config('services.sat_bot.python', base_path('scripts/sat_bot/.venv/bin/python'));
        $scriptPath = (string) config('services.sat_bot.script', base_path('scripts/sat_bot/download_sat_docs.py'));
        $retries = max(1, (int) config('services.sat_bot.retries', 3));
        $timeout = max(60, (int) config('services.sat_bot.timeout', 300));

        if (!$dryRun && (!is_executable($pythonBin) || !is_file($scriptPath))) {
            $this->error("Entorno Playwright no encontrado. Verifica {$pythonBin} y {$scriptPath}.");
            return self::FAILURE;
        }

        [$year, $month] = array_map('intval', explode('-', $period));
        $monthStr = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
        $debugDir = storage_path('logs/sat_bot');
        $okTotal = 0;
        $errTotal = 0;

        foreach ($clients as $client) {
            if ($client->fiel_valid_to && $client->fiel_valid_to->lt($now->copy()->startOfDay())) {
                $this->warn("[{$client->clave} {$client->rfc}] FIEL vencida ({$client->fiel_valid_to->format('Y-m-d')}), omitido.");
                continue;
            }

            if (!Storage::disk('local')->exists($client->fiel_cer_path) || !Storage::disk('local')->exists($client->fiel_key_path)) {
                $this->warn("[{$client->clave} {$client->rfc}] Archivos .cer/.key no encontrados en storage privado, omitido.");
                continue;
            }

            $docsForClient = $this->pendingDocsForClient($client, $year, $month, $wantedDocs, $force);
            if (empty($docsForClient)) {
                $this->line("[{$client->clave} {$client->rfc}] Ya cuenta con " . implode('/', $wantedDocs) . " para {$period}.");
                continue;
            }

            if ($dryRun) {
                $this->info("[DRY-RUN] {$client->clave} | {$client->rfc} | {$client->razon_social} -> " . implode(', ', $docsForClient));
                continue;
            }

            $password = (string) $client->fiel_password;
            if ($password === '') {
                $this->warn("[{$client->clave} {$client->rfc}] Contraseña FIEL vacía, omitido.");
                continue;
            }

            $relDir = "expedientes/clientes/{$client->id}/{$year}/{$monthStr}";
            Storage::disk('public')->makeDirectory($relDir);
            $absOutputDir = Storage::disk('public')->path($relDir);

            $this->info("Procesando [{$client->clave}] {$client->rfc} ({$period}) -> " . implode(', ', $docsForClient));

            $env = [
                'PATH' => getenv('PATH') ?: '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin',
                'HOME' => getenv('HOME') ?: '/var/www',
                'SAT_CER_PATH' => Storage::disk('local')->path($client->fiel_cer_path),
                'SAT_KEY_PATH' => Storage::disk('local')->path($client->fiel_key_path),
                'SAT_FIEL_PASSWORD' => $password,
                'SAT_OUTPUT_DIR' => $absOutputDir,
                'SAT_DEBUG_DIR' => $debugDir,
                'SAT_PERIOD' => $period,
                'SAT_RFC' => (string) $client->rfc,
                'SAT_DOCS' => implode(',', $docsForClient),
                'SAT_RETRIES' => (string) $retries,
            ];
            $browsersPath = getenv('PLAYWRIGHT_BROWSERS_PATH') ?: (is_dir('/var/www/.cache/ms-playwright') ? '/var/www/.cache/ms-playwright' : '');
            if ($browsersPath !== '') {
                $env['PLAYWRIGHT_BROWSERS_PATH'] = $browsersPath;
            }

            $process = new Process([$pythonBin, $scriptPath], base_path(), $env);
            $process->setTimeout($timeout);

            try {
                $process->run();
                $stdout = trim($process->getOutput());
                $lines = array_values(array_filter(explode("\n", $stdout), fn ($l) => trim($l) !== ''));
                $lastLine = end($lines) ?: '';
                $payload = json_decode($lastLine, true);

                if (!is_array($payload)) {
                    $errMsg = 'Salida inválida del bot SAT: ' . trim($process->getErrorOutput() ?: $stdout);
                    foreach ($docsForClient as $docKey) {
                        $this->recordFailure($client, $period, $docKey, $errMsg, null, 1);
                        $errTotal++;
                    }
                    $this->error("  Error: {$errMsg}");
                    continue;
                }

                $summary = self::ingestBotResult($client, $period, $payload);
                $okTotal += $summary['ok'];
                $errTotal += $summary['error'];

                foreach ($docsForClient as $docKey) {
                    $st = $payload[$docKey]['status'] ?? 'error';
                    if ($st === 'ok') {
                        $this->info("  [OK] {$docKey} guardado.");
                    } else {
                        $msg = $payload[$docKey]['error'] ?? 'Error desconocido';
                        $shot = $payload[$docKey]['screenshot'] ?? '';
                        $this->error("  [ERROR] {$docKey}: {$msg}" . ($shot ? " (captura: {$shot})" : ''));
                    }
                }
            } catch (\Throwable $e) {
                Log::error('Excepción ejecutando bot SAT', [
                    'client_id' => $client->id,
                    'rfc' => $client->rfc,
                    'error' => $e->getMessage(),
                ]);
                foreach ($docsForClient as $docKey) {
                    $this->recordFailure($client, $period, $docKey, $e->getMessage(), null, 1);
                    $errTotal++;
                }
                $this->error("  Excepción: {$e->getMessage()}");
            }
        }

        if (!$dryRun) {
            $this->info("Proceso finalizado ({$period}): {$okTotal} descargado(s), {$errTotal} con error.");
        }

        return $errTotal > 0 && $okTotal === 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Determina qué documentos faltan por descargar para el periodo solicitado.
     *
     * @param  array<int, string>  $wantedDocs
     * @return array<int, string>
     */
    private function pendingDocsForClient(Client $client, int $year, int $month, array $wantedDocs, bool $force): array
    {
        if ($force) {
            return $wantedDocs;
        }

        $typeMap = [
            'csf' => 'constancia_fiscal',
            'opinion' => 'opinion_cumplimiento',
        ];

        $existing = ClientDocument::where('client_id', $client->id)
            ->where('year', $year)
            ->where('month', $month)
            ->whereIn('document_type', array_values($typeMap))
            ->get()
            ->keyBy('document_type');

        $pending = [];
        foreach ($wantedDocs as $key) {
            $docType = $typeMap[$key];
            $doc = $existing->get($docType);
            if (!$doc || !$doc->file_path || !Storage::disk('public')->exists($doc->file_path)) {
                $pending[] = $key;
            }
        }

        return $pending;
    }

    /**
     * Registra en storage/BD el resultado JSON entregado por el bot Python.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: int, error: int}
     */
    public static function ingestBotResult(Client $client, string $period, array $payload): array
    {
        [$year, $month] = array_map('intval', explode('-', $period));
        $monthStr = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
        $periodUnder = str_replace('-', '_', $period);

        $map = [
            'csf' => [
                'document_type' => 'constancia_fiscal',
                'title' => 'Constancia Situación Fiscal',
                'file_name' => "csf_{$periodUnder}.pdf",
            ],
            'opinion' => [
                'document_type' => 'opinion_cumplimiento',
                'title' => 'Opinión de Cumplimiento',
                'file_name' => "opinion_{$periodUnder}.pdf",
            ],
        ];

        $ok = 0;
        $err = 0;

        foreach ($map as $key => $meta) {
            $entry = $payload[$key] ?? null;
            if (!is_array($entry) || ($entry['status'] ?? 'skipped') === 'skipped') {
                continue;
            }

            $attempts = max(1, (int) ($entry['attempts'] ?? 1));
            $relPath = "expedientes/clientes/{$client->id}/{$year}/{$monthStr}/{$meta['file_name']}";

            if (($entry['status'] ?? '') === 'ok' && Storage::disk('public')->exists($relPath)) {
                $size = (int) Storage::disk('public')->size($relPath);

                $existing = ClientDocument::where('client_id', $client->id)
                    ->where('document_type', $meta['document_type'])
                    ->where('year', $year)
                    ->where('month', $month)
                    ->first();

                if ($existing) {
                    if ($existing->file_path && $existing->file_path !== $relPath) {
                        $existing->deleteFileIfUnreferenced();
                    }
                    $existing->update([
                        'title' => $meta['title'],
                        'file_path' => $relPath,
                        'file_name' => $meta['file_name'],
                        'file_extension' => 'pdf',
                        'file_size' => $size,
                    ]);
                } else {
                    ClientDocument::create([
                        'client_id' => $client->id,
                        'user_id' => null,
                        'document_type' => $meta['document_type'],
                        'title' => $meta['title'],
                        'file_path' => $relPath,
                        'file_name' => $meta['file_name'],
                        'file_extension' => 'pdf',
                        'file_size' => $size,
                        'year' => $year,
                        'month' => $month,
                    ]);
                }

                if ($key === 'csf') {
                    $client->update(['constancia_path' => $relPath]);
                }

                SatDownloadLog::create([
                    'client_id' => $client->id,
                    'period' => $period,
                    'doc_type' => $key,
                    'status' => 'ok',
                    'file_path' => $relPath,
                    'attempts' => $attempts,
                    'downloaded_at' => now(),
                ]);

                ActivityLog::create([
                    'user_id' => null,
                    'user_name' => 'Bot SAT Mensual',
                    'client_id' => $client->id,
                    'module' => 'expediente',
                    'action' => 'update',
                    'description' => "Descargó automáticamente {$meta['title']} ({$meta['file_name']})",
                    'details' => ['period' => $period, 'doc_type' => $key, 'file_path' => $relPath],
                    'created_at' => now(),
                ]);

                $ok++;
            } else {
                $errMsg = (string) ($entry['error'] ?? 'El archivo PDF no se generó en disco.');
                $shot = !empty($entry['screenshot']) ? (string) $entry['screenshot'] : null;

                SatDownloadLog::create([
                    'client_id' => $client->id,
                    'period' => $period,
                    'doc_type' => $key,
                    'status' => 'error',
                    'screenshot_path' => $shot,
                    'error_message' => $errMsg,
                    'attempts' => $attempts,
                ]);

                $err++;
            }
        }

        return ['ok' => $ok, 'error' => $err];
    }

    private function recordFailure(Client $client, string $period, string $docType, string $message, ?string $screenshot, int $attempts): void
    {
        SatDownloadLog::create([
            'client_id' => $client->id,
            'period' => $period,
            'doc_type' => $docType,
            'status' => 'error',
            'screenshot_path' => $screenshot,
            'error_message' => $message,
            'attempts' => $attempts,
        ]);
    }
}
