<?php

namespace App\Services;

use App\Constants\SatBancos;
use App\Models\Client;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiSummaryService
{
    /**
     * Generates an AI summary for a client based on their comments using Groq Cloud.
     *
     * @param Client $client
     * @return void
     */
    public function generateForClient(Client $client): void
    {
        // 1. Get recent comments
        $comments = $client->comments()
            ->latest()
            ->limit(30) // Groq maneja contextos amplios de forma eficiente
            ->pluck('content')
            ->implode("\n- ");

        if (empty($comments)) {
            $client->update(['ai_summary' => 'No hay comentarios suficientes para generar un resumen.']);
            return;
        }

        // 2. Configuration for Groq
        $apiKey = config('services.groq.key');
        $model = config('services.groq.model', 'openai/gpt-oss-120b');
        $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

        if (empty($apiKey)) {
            Log::error("Groq API Key no configurada.");
            $client->update(['ai_summary' => 'Error: Configuración de IA incompleta (API Key faltante).']);
            return;
        }

        // 3. Prepare the prompt (System + User)
        $systemPrompt = "Eres un asistente experto en gestión de clientes industriales. Tu objetivo es resumir interacciones de ventas y convertirlas en información accionable.";
        $userPrompt = "A continuación tienes una lista de comentarios y notas de seguimiento sobre el cliente '{$client->razon_social}'. 
        Por favor, redacta un resumen ejecutivo de máximo 3 párrafos que incluya:
        1. Estado actual de la relación.
        2. Problemas o necesidades pendientes detectadas.
        3. Próximas acciones recomendadas.

        Usa un tono profesional, directo y en español.
        
        Notas del cliente:
        - {$comments}";

        try {
            // 4. Call Groq API via HTTP Client
            $response = Http::withToken($apiKey)
                ->timeout(30)
                ->post($apiUrl, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.5,
                    'max_tokens' => 1024,
                ]);

            if ($response->failed()) {
                throw new \Exception("Groq API Error: " . $response->body());
            }

            $data = $response->json();
            $summary = $data['choices'][0]['message']['content'] ?? null;

            if (!$summary) {
                throw new \Exception("Respuesta de Groq vacía o malformada.");
            }

            // 5. Save results
            $client->update([
                'ai_summary' => $summary,
            ]);

            Log::info("Resumen de Groq generado exitosamente para el cliente ID: {$client->id}");

        } catch (\Exception $e) {
            Log::error("Error en Groq para el cliente ID {$client->id}: " . $e->getMessage());
            
            if (str_contains($e->getMessage(), '429') || str_contains($e->getMessage(), 'rate_limit')) {
                $client->update(['ai_summary' => 'El servicio de Groq está temporalmente saturado. Reintenta en unos segundos.']);
            } else {
                $client->update(['ai_summary' => 'Ocurrió un error al procesar el resumen con Groq. Por favor, verifica la conexión.']);
            }
        }
    }

    /**
     * Calcula qué bancos y documentos del expediente le faltan a un afiliado y pide un resumen a Groq.
     * Nunca envía contraseñas, números de tarjeta, CVV ni NIPs a la IA.
     *
     * @return array<string, mixed>
     */
    public function analyzeAffiliateStatus(Client $client): array
    {
        // 1. Universo de bancos activos en la cartera (ordenados por código Excel)
        $codeByName = array_flip(SatBancos::excelCodeMap());
        $activeBanksSet = [];

        foreach (Client::select('bancos')->whereNotNull('bancos')->cursor() as $row) {
            if (!is_array($row->bancos)) {
                continue;
            }
            foreach ($row->bancos as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $cat = (string) ($item['categoria'] ?? (!empty($item['tiene_tdc']) ? 'tdc' : 'debito'));
                $bank = trim((string) ($item['banco'] ?? ''));
                if ($bank !== '' && $cat !== 'acceso') {
                    $activeBanksSet[$bank] = $codeByName[$bank] ?? '999';
                }
            }
        }
        asort($activeBanksSet);

        // 2. Bancos que SÍ tiene este afiliado (sin datos sensibles)
        $clientBanksMap = [];
        $clientBancos = is_array($client->bancos) ? $client->bancos : [];
        foreach ($clientBancos as $item) {
            if (!is_array($item)) {
                continue;
            }
            $cat = (string) ($item['categoria'] ?? (!empty($item['tiene_tdc']) ? 'tdc' : 'debito'));
            $bank = trim((string) ($item['banco'] ?? ''));
            if ($bank === '' || $cat === 'acceso') {
                continue;
            }
            $prod = trim((string) ($item['producto'] ?? strtoupper($cat)));
            $clientBanksMap[$bank][] = $prod;
        }

        $bancosTiene = [];
        foreach ($clientBanksMap as $bank => $prods) {
            $bancosTiene[] = [
                'code' => $codeByName[$bank] ?? '',
                'banco' => $bank,
                'productos' => array_values(array_unique($prods)),
            ];
        }

        $bancosFaltantes = [];
        foreach ($activeBanksSet as $bank => $code) {
            if (!isset($clientBanksMap[$bank])) {
                $bancosFaltantes[] = [
                    'code' => $code === '999' ? '' : $code,
                    'banco' => $bank,
                ];
            }
        }

        // 3. Documentos del expediente (catálogo oficial de 9 tipos en el período más reciente con docs)
        $catalog = MunicipiosDocumentsImporter::DOCUMENT_TITLES;
        $docs = $client->documents()->get(['document_type', 'year', 'month', 'file_name']);

        $latestPeriod = null;
        $latestKey = 0;
        foreach ($docs as $d) {
            $k = ((int) $d->year) * 100 + ((int) $d->month);
            if ($k > $latestKey) {
                $latestKey = $k;
                $latestPeriod = sprintf('%04d-%02d', (int) $d->year, (int) $d->month);
            }
        }

        $presentTypes = [];
        foreach ($docs as $d) {
            if ($latestPeriod === null || (((int) $d->year) * 100 + ((int) $d->month)) === $latestKey) {
                $presentTypes[(string) $d->document_type] = true;
            }
        }

        $documentosTiene = [];
        $documentosFaltantes = [];
        foreach ($catalog as $typeKey => $label) {
            if (isset($presentTypes[$typeKey])) {
                $documentosTiene[] = $label;
            } else {
                $documentosFaltantes[] = $label;
            }
        }

        // 4. Llamada a Groq Cloud para redactar el resumen ejecutivo accionable
        $apiKey = config('services.groq.key');
        $model = config('services.groq.model', 'openai/gpt-oss-120b');
        $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

        $aiSummary = null;
        $aiUsed = false;
        $aiError = null;

        if (empty($apiKey)) {
            $aiError = 'GROQ_API_KEY no está configurada en el servidor (.env). Se muestran los faltantes exactos calculados del sistema.';
        } else {
            $tieneBancosTxt = empty($bancosTiene)
                ? 'Ninguno'
                : implode(', ', array_map(
                    static fn (array $b): string => $b['banco'] . ' (' . implode('/', $b['productos']) . ')',
                    $bancosTiene
                ));
            $faltanBancosTxt = empty($bancosFaltantes)
                ? 'Ninguno (tiene todos los bancos activos)'
                : implode(', ', array_map(
                    static fn (array $b): string => ($b['code'] !== '' ? $b['code'] . ' ' : '') . $b['banco'],
                    $bancosFaltantes
                ));
            $tieneDocsTxt = empty($documentosTiene) ? 'Ninguno' : implode(', ', $documentosTiene);
            $faltanDocsTxt = empty($documentosFaltantes) ? 'Ninguno (expediente completo 9/9)' : implode(', ', $documentosFaltantes);
            $periodoTxt = $latestPeriod ?? 'Sin documentos cargados';

            $systemPrompt = 'Eres un asistente operativo del sistema CINSDEI. Redacta resúmenes breves, claros y directos en español sin emojis, basándote únicamente en los datos proporcionados.';
            $userPrompt = "Genera un resumen operativo claro y breve del afiliado:\n"
                . "- Clave: " . ($client->clave ?: 'Sin clave') . "\n"
                . "- Nombre: {$client->razon_social}\n"
                . "- RFC: " . ($client->rfc ?: 'Sin RFC') . "\n"
                . "- Bancos donde SÍ tiene cuenta (" . count($bancosTiene) . "): {$tieneBancosTxt}\n"
                . "- Bancos donde NO tiene cuenta / faltantes (" . count($bancosFaltantes) . "): {$faltanBancosTxt}\n"
                . "- Período más reciente del expediente: {$periodoTxt}\n"
                . "- Documentos cargados (" . count($documentosTiene) . "/9): {$tieneDocsTxt}\n"
                . "- Documentos faltantes del expediente (" . count($documentosFaltantes) . "/9): {$faltanDocsTxt}\n\n"
                . "Estructura la respuesta en 3 puntos cortos:\n"
                . "1. Estado general del afiliado.\n"
                . "2. Bancos que le faltan por abrir (destacando primero bancos principales como Banamex, BBVA, Santander, Banorte, Inbursa, Scotiabank, Azteca, BanCoppel si faltan).\n"
                . "3. Documentos que faltan en su expediente y siguiente paso recomendado.";

            try {
                $response = Http::withToken($apiKey)
                    ->timeout(30)
                    ->post($apiUrl, [
                        'model' => $model,
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => $userPrompt],
                        ],
                        'temperature' => 0.3,
                        'max_tokens' => 700,
                    ]);

                if ($response->failed()) {
                    throw new \RuntimeException('Groq HTTP ' . $response->status());
                }

                $content = $response->json('choices.0.message.content');
                if (is_string($content) && trim($content) !== '') {
                    $clean = trim((string) preg_replace('/<think>.*?<\/think>/s', '', $content));
                    $aiSummary = $clean !== '' ? $clean : trim($content);
                    $aiUsed = true;
                } else {
                    $aiError = 'Groq devolvió una respuesta vacía.';
                }
            } catch (\Throwable $e) {
                Log::error("Error Groq diagnóstico afiliado {$client->id}: " . $e->getMessage());
                $aiError = str_contains($e->getMessage(), '429')
                    ? 'Groq está temporalmente saturado. Reintenta en unos segundos.'
                    : 'No se pudo conectar con Groq; se muestran los faltantes exactos calculados del sistema.';
            }
        }

        return [
            'client' => [
                'id' => $client->id,
                'clave' => (string) ($client->clave ?? ''),
                'razon_social' => (string) $client->razon_social,
                'rfc' => (string) ($client->rfc ?? ''),
            ],
            'bancos_tiene' => $bancosTiene,
            'bancos_faltantes' => $bancosFaltantes,
            'periodo_expediente' => $latestPeriod,
            'documentos_tiene' => $documentosTiene,
            'documentos_faltantes' => $documentosFaltantes,
            'ai_summary' => $aiSummary,
            'ai_used' => $aiUsed,
            'ai_error' => $aiError,
        ];
    }
}
