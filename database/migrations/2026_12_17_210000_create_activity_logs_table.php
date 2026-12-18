<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name');
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('module', 60)->index();
                $table->string('action', 40)->index();
                $table->string('description', 500);
                $table->json('details')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        // Recuperar movimientos recientes (últimos 7 días, incluido hoy) ya existentes en tablas del sistema
        if (app()->runningUnitTests()) {
            return;
        }

        $since = now()->subDays(7)->startOfDay();
        $usersMap = DB::table('users')->pluck('name', 'id')->all();
        $clientsMap = DB::table('clients')->get(['id', 'clave', 'razon_social', 'bancos', 'created_at', 'updated_at', 'user_id'])->keyBy('id');

        $clientLabel = static function ($client): string {
            if (!$client) return 'Afiliado';
            $clave = trim((string) ($client->clave ?? ''));
            return trim(($clave !== '' ? "{$clave} " : '') . ($client->razon_social ?? ''));
        };

        $batch = [];

        // 1. Documentos subidos a expedientes
        if (Schema::hasTable('client_documents')) {
            $docs = DB::table('client_documents')
                ->where('updated_at', '>=', $since)
                ->orderBy('updated_at')
                ->get(['id', 'client_id', 'user_id', 'document_type', 'file_name', 'year', 'month', 'created_at', 'updated_at']);

            foreach ($docs as $doc) {
                $c = $clientsMap->get($doc->client_id);
                $uName = $doc->user_id ? ($usersMap[$doc->user_id] ?? 'Usuario #' . $doc->user_id) : 'Sistema';
                $batch[] = [
                    'user_id' => $doc->user_id,
                    'user_name' => $uName,
                    'client_id' => $doc->client_id,
                    'module' => 'Expedientes',
                    'action' => 'subir',
                    'description' => "Subió documento ({$doc->document_type}): {$doc->file_name} ({$doc->year}-" . str_pad((string) $doc->month, 2, '0', STR_PAD_LEFT) . ") en " . $clientLabel($c),
                    'details' => json_encode(['backfill' => true, 'file_name' => $doc->file_name, 'document_type' => $doc->document_type], JSON_UNESCAPED_UNICODE),
                    'ip_address' => null,
                    'created_at' => $doc->updated_at ?? $doc->created_at,
                ];
            }
        }

        // 2. Comentarios en bitácora de clientes
        if (Schema::hasTable('client_comments')) {
            $comments = DB::table('client_comments')
                ->where('created_at', '>=', $since)
                ->orderBy('created_at')
                ->get(['id', 'client_id', 'user_id', 'content', 'file_path', 'created_at']);

            foreach ($comments as $cm) {
                $c = $clientsMap->get($cm->client_id);
                $uName = $cm->user_id ? ($usersMap[$cm->user_id] ?? 'Usuario #' . $cm->user_id) : 'Sistema';
                $excerpt = mb_substr(trim((string) $cm->content), 0, 120);
                $batch[] = [
                    'user_id' => $cm->user_id,
                    'user_name' => $uName,
                    'client_id' => $cm->client_id,
                    'module' => 'Afiliados',
                    'action' => 'comentar',
                    'description' => "Agregó nota en " . $clientLabel($c) . ($excerpt !== '' ? ": {$excerpt}" : ''),
                    'details' => json_encode(['backfill' => true, 'has_file' => !empty($cm->file_path)], JSON_UNESCAPED_UNICODE),
                    'ip_address' => null,
                    'created_at' => $cm->created_at,
                ];
            }
        }

        // 3. Contratos bancarios, verificaciones de banca y actualizaciones de afiliados recientes
        foreach ($clientsMap as $c) {
            $bancos = json_decode((string) ($c->bancos ?? '[]'), true);
            $hasSpecificBankLog = false;

            if (is_array($bancos)) {
                foreach ($bancos as $b) {
                    if (!is_array($b)) continue;
                    $bankName = trim((string) ($b['banco'] ?? 'Banco'));

                    if (!empty($b['contratos']) && is_array($b['contratos'])) {
                        foreach ($b['contratos'] as $ct) {
                            $ts = $ct['uploaded_at'] ?? null;
                            if ($ts && $ts >= $since->toDateTimeString()) {
                                $hasSpecificBankLog = true;
                                $batch[] = [
                                    'user_id' => null,
                                    'user_name' => 'Usuario (antes de auditoría)',
                                    'client_id' => $c->id,
                                    'module' => 'Contratos',
                                    'action' => 'subir',
                                    'description' => "Subió contrato bancario ({$bankName}): " . ($ct['name'] ?? 'archivo') . " en " . $clientLabel($c),
                                    'details' => json_encode(['backfill' => true, 'banco' => $bankName, 'file_name' => $ct['name'] ?? null], JSON_UNESCAPED_UNICODE),
                                    'ip_address' => null,
                                    'created_at' => $ts,
                                ];
                            }
                        }
                    }

                    if (!empty($b['verificacion_banca']['uploaded_at'])) {
                        $ts = $b['verificacion_banca']['uploaded_at'];
                        if ($ts >= $since->toDateTimeString()) {
                            $hasSpecificBankLog = true;
                            $vName = trim((string) ($b['verificacion_banca']['verified_by'] ?? '')) ?: 'Usuario';
                            $batch[] = [
                                'user_id' => null,
                                'user_name' => $vName,
                                'client_id' => $c->id,
                                'module' => 'Bancos',
                                'action' => 'subir',
                                'description' => "Subió verificación de acceso banca ({$bankName} - Lista para depositar) en " . $clientLabel($c),
                                'details' => json_encode(['backfill' => true, 'banco' => $bankName, 'file_name' => $b['verificacion_banca']['name'] ?? null], JSON_UNESCAPED_UNICODE),
                                'ip_address' => null,
                                'created_at' => $ts,
                            ];
                        }
                    }
                }
            }

            if (!$hasSpecificBankLog && !empty($c->updated_at) && $c->updated_at >= $since->toDateTimeString()) {
                $isNew = !empty($c->created_at) && $c->created_at === $c->updated_at;
                $uName = $c->user_id ? ($usersMap[$c->user_id] ?? 'Usuario') : 'Usuario (antes de auditoría)';
                $batch[] = [
                    'user_id' => $isNew ? $c->user_id : null,
                    'user_name' => $isNew ? $uName : 'Modificado antes de auditoría',
                    'client_id' => $c->id,
                    'module' => 'Afiliados',
                    'action' => $isNew ? 'crear' : 'editar',
                    'description' => ($isNew ? 'Registró afiliado ' : 'Modificó ficha del afiliado ') . $clientLabel($c),
                    'details' => json_encode(['backfill' => true], JSON_UNESCAPED_UNICODE),
                    'ip_address' => null,
                    'created_at' => $c->updated_at,
                ];
            }
        }

        // 4. Citas en Agenda recientes
        if (Schema::hasTable('appointments')) {
            $appts = DB::table('appointments')
                ->where('updated_at', '>=', $since)
                ->get(['id', 'user_id', 'client_id', 'title', 'updated_at']);
            foreach ($appts as $ap) {
                $uName = $ap->user_id ? ($usersMap[$ap->user_id] ?? 'Usuario') : 'Sistema';
                $batch[] = [
                    'user_id' => $ap->user_id,
                    'user_name' => $uName,
                    'client_id' => $ap->client_id,
                    'module' => 'Agenda',
                    'action' => 'editar',
                    'description' => "Registró/actualizó cita: {$ap->title}",
                    'details' => json_encode(['backfill' => true], JSON_UNESCAPED_UNICODE),
                    'ip_address' => null,
                    'created_at' => $ap->updated_at,
                ];
            }
        }

        if ($batch !== []) {
            foreach (array_chunk($batch, 200) as $chunk) {
                DB::table('activity_logs')->insert($chunk);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
