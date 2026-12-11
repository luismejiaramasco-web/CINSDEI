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

        // 4. Llamada a Groq Cloud solicitando diagnóstico estructurado en JSON (sin asteriscos ni Markdown crudo)
        $apiKey = config('services.groq.key');
        $model = config('services.groq.model', 'openai/gpt-oss-120b');
        $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

        $aiSummary = null;
        $aiStructured = null;
        $aiUsed = false;
        $aiError = null;

        // Clasificar bancos faltantes en Principales vs Otros para priorizar seguimiento
        $priorityCodes = ['002', '012', '014', '036', '044', '072', '127', '137'];
        $bancosPrincipalesFaltantes = array_values(array_filter(
            $bancosFaltantes,
            static fn (array $b): bool => in_array($b['code'], $priorityCodes, true)
        ));

        if (empty($apiKey)) {
            $aiError = 'GROQ_API_KEY no está configurada en el servidor (.env). Se muestran los faltantes exactos calculados del sistema.';
        } else {
            $tieneBancosTxt = empty($bancosTiene)
                ? 'Ninguno'
                : implode(', ', array_map(
                    static fn (array $b): string => $b['banco'] . ' (' . implode('/', $b['productos']) . ')',
                    $bancosTiene
                ));
            $faltanPrincTxt = empty($bancosPrincipalesFaltantes)
                ? 'Ninguno (todos los bancos principales están cubiertos)'
                : implode(', ', array_map(static fn (array $b): string => $b['banco'], $bancosPrincipalesFaltantes));
            $faltanBancosTxt = empty($bancosFaltantes)
                ? 'Ninguno'
                : implode(', ', array_map(
                    static fn (array $b): string => ($b['code'] !== '' ? $b['code'] . ' ' : '') . $b['banco'],
                    $bancosFaltantes
                ));
            $tieneDocsTxt = empty($documentosTiene) ? 'Ninguno' : implode(', ', $documentosTiene);
            $faltanDocsTxt = empty($documentosFaltantes) ? 'Ninguno (expediente completo 9/9)' : implode(', ', $documentosFaltantes);
            $periodoTxt = $latestPeriod ?? 'Sin documentos cargados';

            $systemPrompt = 'Eres un analista ejecutivo del sistema CINSDEI. Responde EXCLUSIVAMENTE en JSON válido en español, sin emojis y sin Markdown (sin asteriscos ni almohadillas), usando solo los datos proporcionados.';
            $userPrompt = "Analiza la situación del siguiente afiliado y devuelve un JSON con exactamente estas claves:\n"
                . "{\n"
                . "  \"estado\": \"Completo | En progreso | Atención prioritaria\",\n"
                . "  \"resumen_ejecutivo\": \"2 oraciones breves y ejecutivas sobre su situación general.\",\n"
                . "  \"analisis_bancos\": \"1 o 2 oraciones claras sobre su cobertura bancaria y qué bancos principales faltan.\",\n"
                . "  \"analisis_expediente\": \"1 o 2 oraciones claras sobre el estado de sus documentos del expediente.\",\n"
                . "  \"proximos_pasos\": [\"Paso concreto 1\", \"Paso concreto 2\", \"Paso concreto 3\"]\n"
                . "}\n\n"
                . "Datos del afiliado:\n"
                . "- Clave: " . ($client->clave ?: 'Sin clave') . "\n"
                . "- Nombre: {$client->razon_social}\n"
                . "- RFC: " . ($client->rfc ?: 'Sin RFC') . "\n"
                . "- Bancos con cuenta (" . count($bancosTiene) . " de " . count($activeBanksSet) . "): {$tieneBancosTxt}\n"
                . "- Bancos principales faltantes: {$faltanPrincTxt}\n"
                . "- Todos los bancos sin cuenta (" . count($bancosFaltantes) . "): {$faltanBancosTxt}\n"
                . "- Período expediente: {$periodoTxt}\n"
                . "- Documentos cargados (" . count($documentosTiene) . "/9): {$tieneDocsTxt}\n"
                . "- Documentos faltantes (" . count($documentosFaltantes) . "/9): {$faltanDocsTxt}";

            try {
                $response = Http::withToken($apiKey)
                    ->timeout(30)
                    ->post($apiUrl, [
                        'model' => $model,
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => $userPrompt],
                        ],
                        'response_format' => ['type' => 'json_object'],
                        'temperature' => 0.25,
                        'max_tokens' => 1500,
                    ]);

                if ($response->failed()) {
                    throw new \RuntimeException('Groq HTTP ' . $response->status());
                }

                $content = $response->json('choices.0.message.content');
                if (is_string($content) && trim($content) !== '') {
                    $clean = trim((string) preg_replace('/<think>.*?<\/think>/s', '', $content));
                    $clean = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $clean));
                    $decoded = json_decode($clean, true);

                    if (is_array($decoded) && !empty($decoded['resumen_ejecutivo'])) {
                        $aiStructured = [
                            'estado' => $this->stripMarkdown((string) ($decoded['estado'] ?? 'En progreso')),
                            'resumen_ejecutivo' => $this->stripMarkdown((string) $decoded['resumen_ejecutivo']),
                            'analisis_bancos' => $this->stripMarkdown((string) ($decoded['analisis_bancos'] ?? '')),
                            'analisis_expediente' => $this->stripMarkdown((string) ($decoded['analisis_expediente'] ?? '')),
                            'proximos_pasos' => array_values(array_filter(array_map(
                                fn ($s): string => $this->stripMarkdown((string) $s),
                                is_array($decoded['proximos_pasos'] ?? null) ? $decoded['proximos_pasos'] : []
                            ))),
                        ];
                        $aiSummary = $aiStructured['resumen_ejecutivo'];
                        $aiUsed = true;
                    } else {
                        $aiSummary = $this->stripMarkdown($clean !== '' ? $clean : trim($content));
                        $aiUsed = true;
                    }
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
            'bancos_principales_faltantes' => $bancosPrincipalesFaltantes,
            'total_bancos_activos' => count($activeBanksSet),
            'periodo_expediente' => $latestPeriod,
            'documentos_tiene' => $documentosTiene,
            'documentos_faltantes' => $documentosFaltantes,
            'ai_summary' => $aiSummary,
            'ai_structured' => $aiStructured,
            'ai_used' => $aiUsed,
            'ai_error' => $aiError,
        ];
    }

    private function stripMarkdown(string $text): string
    {
        $clean = str_replace(['**', '__', '###', '##', '`'], '', $text);
        return trim((string) preg_replace('/[ \t]+/', ' ', $clean));
    }
}
