<?php

namespace App\Services;

use App\Constants\SatBancos;
use App\Models\Client;
use App\Models\ZenfiReport;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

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

    /**
     * Analiza un reporte ZENFIS (métricas del concentrado + todas sus capturas) con Groq,
     * reclasifica automáticamente cada imagen (OCR/Vision + IA) y persiste en `zenfi_reports`.
     *
     * @return array<string, mixed>
     */
    public function analyzeZenfiReport(ZenfiReport $report, bool $updateMetricsFromPhotos = false, bool $forceRescanOcr = false): array
    {
        $apiKey = config('services.groq.key');
        $model = config('services.groq.model', 'openai/gpt-oss-120b');
        $visionModel = trim((string) config('services.groq.vision_model', ''));
        $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

        if (empty($apiKey)) {
            return [
                'ok' => false,
                'error' => 'GROQ_API_KEY no está configurada en el servidor (.env).',
            ];
        }

        $images = is_array($report->images) ? $report->images : [];
        $ocrSource = 'metadata';
        $imagesChanged = false;

        // 1. Extraer texto real de cada captura si hay modelo Vision en Groq o Tesseract en el servidor
        $tesseract = $visionModel === '' ? $this->findTesseractBinary() : null;
        $disk = Storage::disk('public');

        foreach ($images as $i => $img) {
            if (!is_array($img) || empty($img['path'])) {
                continue;
            }
            $existingOcr = trim((string) ($img['ocr_text'] ?? ''));
            // Reusar OCR cacheado solo si no se pidió reescanear y es suficientemente largo
            if (!$forceRescanOcr && $existingOcr !== '' && mb_strlen($existingOcr) >= 80) {
                $ocrSource = $visionModel !== '' ? 'vision' : 'ocr';
                $detectedByOcr = ZenfiImporter::classifyImageByText($existingOcr);
                if ($detectedByOcr !== null && ($img['category'] ?? 'otra') !== $detectedByOcr) {
                    $images[$i]['category'] = $detectedByOcr;
                    $images[$i]['label'] = ZenfiImporter::IMAGE_CATEGORIES[$detectedByOcr] ?? 'Captura';
                    $imagesChanged = true;
                }
                continue;
            }

            $absPath = $disk->path((string) $img['path']);
            if (!is_file($absPath)) {
                continue;
            }

            $extracted = null;
            if ($visionModel !== '' && $i < 12) {
                $extracted = $this->extractImageWithGroqVision($apiKey, $visionModel, $absPath, (string) ($img['label'] ?? 'Captura Zenfi'));
                if ($extracted !== null) {
                    $ocrSource = 'vision';
                }
            } elseif ($tesseract !== null) {
                $extracted = $this->extractImageWithTesseract($tesseract, $absPath);
                if ($extracted !== null) {
                    $ocrSource = 'ocr';
                }
            }

            if ($extracted !== null && $extracted !== '') {
                $images[$i]['ocr_text'] = $extracted;
                $detectedByOcr = ZenfiImporter::classifyImageByText($extracted);
                if ($detectedByOcr !== null) {
                    $images[$i]['category'] = $detectedByOcr;
                    $images[$i]['label'] = ZenfiImporter::IMAGE_CATEGORIES[$detectedByOcr] ?? 'Captura';
                }
                $imagesChanged = true;
            }
        }

        if ($imagesChanged) {
            $images = ZenfiImporter::sortImages($images);
            $report->images = $images;
        }

        // Extraer métricas exactas desde el OCR antes de armar el prompt para que Groq vea los números reales
        $ocrMetrics = ZenfiImporter::extractMetricsFromOcr($images);
        if ($updateMetricsFromPhotos && !empty($ocrMetrics)) {
            if (isset($ocrMetrics['puntos'])) {
                $report->puntos = (int) $ocrMetrics['puntos'];
                $report->estatus_calificacion = ZenfiImporter::scoreLabel($report->puntos);
            }
            foreach (['cuentas_activas', 'consultas_buro', 'alertas', 'anos_experiencia'] as $intField) {
                if (isset($ocrMetrics[$intField])) {
                    $report->{$intField} = (int) $ocrMetrics[$intField];
                }
            }
            foreach (['puntualidad', 'uso_creditos'] as $pctField) {
                if (isset($ocrMetrics[$pctField])) {
                    $report->{$pctField} = (float) $ocrMetrics[$pctField];
                }
            }
        }

        // 2. Construir contexto financiero + inventario detallado de cada fotografía
        $puntosTxt = $report->puntos !== null
            ? "{$report->puntos} puntos (escala Zenfi 456 a 760, nivel: " . ($report->estatus_calificacion ?: ZenfiImporter::scoreLabel($report->puntos)) . ')'
            : ($report->estatus_calificacion ?: 'Sin calificación registrada');

        $detalleTxt = 'Sin desglose individual en Excel';
        if (is_array($report->detalle_cuentas) && !empty($report->detalle_cuentas)) {
            $parts = [];
            foreach ($report->detalle_cuentas as $d) {
                $u = isset($d['uso']) && $d['uso'] !== null ? $d['uso'] . '%' : 'N/D';
                $p = isset($d['puntualidad']) && $d['puntualidad'] !== null ? $d['puntualidad'] . '%' : 'N/D';
                $parts[] = ($d['tipo'] ?? 'Cuenta') . " (Uso: {$u}, Puntualidad: {$p})";
            }
            $detalleTxt = implode('; ', $parts);
        }

        $imagesLines = [];
        foreach ($images as $idx => $img) {
            $fname = (string) ($img['file_name'] ?? ('Imagen ' . ($idx + 1)));
            $catLabel = (string) ($img['label'] ?? ($img['category'] ?? 'Captura'));
            $ocr = trim((string) ($img['ocr_text'] ?? ''));
            $line = ($idx + 1) . ". Archivo: {$fname} | Categoría: {$catLabel}";
            if ($ocr !== '') {
                $line .= " | Contenido leído de la imagen: " . mb_substr($ocr, 0, 500);
            }
            $imagesLines[] = $line;
        }
        $imagesBlock = empty($imagesLines)
            ? 'Este afiliado aún no tiene capturas de Zenfi cargadas.'
            : implode("\n", $imagesLines);

        $systemPrompt = 'Eres un asesor financiero y analista de Buró de Crédito (Zenfi) del sistema CINSDEI. Responde EXCLUSIVAMENTE en JSON válido en español, sin emojis y sin Markdown (sin asteriscos ni almohadillas). No inventes cifras que no estén en los datos o en el texto leído de las capturas.';
        $userPrompt = "Analiza el perfil Zenfi y todas las capturas de este afiliado. Devuelve un JSON con exactamente estas claves:\n"
            . "{\n"
            . "  \"nivel\": \"Excelente | Bueno | Regular | Atención prioritaria | Sin calificación\",\n"
            . "  \"puntos_resumen\": \"1 oración clara indicando cuántos puntos tiene y qué significa ese puntaje en Zenfi/Buró.\",\n"
            . "  \"resumen_general\": \"2 o 3 oraciones ejecutivas resumiendo toda su situación crediticia actual.\",\n"
            . "  \"metricas_detectadas\": {\n"
            . "    \"puntos\": null,\n"
            . "    \"cuentas_activas\": null,\n"
            . "    \"consultas_buro\": null,\n"
            . "    \"alertas\": null,\n"
            . "    \"puntualidad\": null,\n"
            . "    \"uso_creditos\": null,\n"
            . "    \"anos_experiencia\": null\n"
            . "  },\n"
            . "  \"imagenes_explicadas\": [\n"
            . "    {\"archivo\": \"nombre exacto del archivo\", \"categoria_clave\": \"calificacion|alertas|puntualidad|uso_creditos|experiencia|cuentas_activas|consultas_buro|detalle_otorgante|otra\", \"categoria\": \"nombre legible de la categoría\", \"explicacion\": \"1 o 2 oraciones concretas explicando qué muestra esa captura y qué implica para el afiliado.\"}\n"
            . "  ],\n"
            . "  \"hallazgos_clave\": [\"Hallazgo concreto 1\", \"Hallazgo concreto 2\", \"Hallazgo concreto 3\"],\n"
            . "  \"recomendaciones\": [\"Acción concreta 1 para mejorar su puntaje o salud financiera\", \"Acción 2\", \"Acción 3\", \"Acción 4\"]\n"
            . "}\n\n"
            . "Reglas:\n"
            . "- En metricas_detectadas llena solo los números reales del afiliado (NUNCA tomes los extremos fijos de la escala de Zenfi: 456 ni 760 del velocímetro, ni 0 de '0-30%' o '0-96%' o '0-3 años').\n"
            . "- En imagenes_explicadas incluye una entrada por cada captura listada abajo con su categoria_clave exacta (si hay más de 15, agrupa solo las repetidas de la misma categoría indicando sus archivos).\n"
            . "- Referencias Zenfi: Puntualidad excelente >= 99%, Regular 97-98%, Mejorable <= 96%; Uso de créditos excelente 0-30%, Regular 31-50%, Malo >= 51%; Alertas > 0 requieren revisión por posibles cambios de domicilio/teléfono o robo de identidad; exceso de consultas a Buró baja el score.\n\n"
            . "Datos del afiliado:\n"
            . "- Clave: {$report->clave}\n"
            . "- Nombre: {$report->nombre_completo}\n"
            . "- Fecha de consulta: " . ($report->fecha_consulta ? $report->fecha_consulta->format('Y-m-d') : 'Sin fecha') . "\n"
            . "- Puntos Zenfi: {$puntosTxt}\n"
            . "- Cuentas activas: " . ($report->cuentas_activas !== null ? $report->cuentas_activas : 'N/D') . "\n"
            . "- Consultas a Buró: " . ($report->consultas_buro !== null ? $report->consultas_buro : 'N/D') . "\n"
            . "- Alertas de Buró: " . ($report->alertas !== null ? $report->alertas : 'N/D') . "\n"
            . "- Puntualidad: " . ($report->puntualidad !== null ? $report->puntualidad . '%' : 'N/D') . "\n"
            . "- Uso de créditos: " . ($report->uso_creditos !== null ? $report->uso_creditos . '%' : 'N/D') . "\n"
            . "- Años de experiencia: " . ($report->anos_experiencia !== null ? $report->anos_experiencia : 'N/D') . "\n"
            . "- Desglose por otorgante (Excel): {$detalleTxt}\n\n"
            . "Capturas disponibles (" . count($images) . "):\n{$imagesBlock}";

        try {
            $response = Http::withToken($apiKey)
                ->timeout(45)
                ->post($apiUrl, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'response_format' => ['type' => 'json_object'],
                    'temperature' => 0.25,
                    'max_tokens' => 2400,
                ]);

            if ($response->failed()) {
                throw new \RuntimeException('Groq HTTP ' . $response->status());
            }

            $content = $response->json('choices.0.message.content');
            if (!is_string($content) || trim($content) === '') {
                throw new \RuntimeException('Groq devolvió una respuesta vacía.');
            }

            $clean = trim((string) preg_replace('/<think>.*?<\/think>/s', '', $content));
            $clean = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $clean));
            $decoded = json_decode($clean, true);

            if (!is_array($decoded) || empty($decoded['resumen_general'])) {
                throw new \RuntimeException('Respuesta de Groq fuera de formato JSON esperado.');
            }

            $imagenesExplicadas = [];
            $aiCatByFile = [];
            if (is_array($decoded['imagenes_explicadas'] ?? null)) {
                foreach ($decoded['imagenes_explicadas'] as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $arch = $this->stripMarkdown((string) ($item['archivo'] ?? ''));
                    $catKey = ZenfiImporter::normalizeCategoryKey((string) ($item['categoria_clave'] ?? ($item['categoria'] ?? 'otra')));
                    $catLabel = ZenfiImporter::IMAGE_CATEGORIES[$catKey] ?? $this->stripMarkdown((string) ($item['categoria'] ?? 'Captura'));
                    if ($arch !== '' && $catKey !== 'otra') {
                        $aiCatByFile[mb_strtolower($arch)] = $catKey;
                    }
                    $imagenesExplicadas[] = [
                        'archivo' => $arch,
                        'categoria_clave' => $catKey,
                        'categoria' => $catLabel,
                        'explicacion' => $this->stripMarkdown((string) ($item['explicacion'] ?? '')),
                    ];
                }
            }

            // Aplicar clasificación sugerida por Groq si OCR no determinó categoría específica
            if (!empty($aiCatByFile) && !empty($images)) {
                $reclassified = false;
                foreach ($images as $idx => $img) {
                    $fnKey = mb_strtolower((string) ($img['file_name'] ?? ''));
                    if (!isset($aiCatByFile[$fnKey])) {
                        continue;
                    }
                    $k = $aiCatByFile[$fnKey];
                    $ocrCat = !empty($img['ocr_text']) ? ZenfiImporter::classifyImageByText((string) $img['ocr_text']) : null;
                    if ($ocrCat === null && ($img['category'] ?? 'otra') !== $k) {
                        $images[$idx]['category'] = $k;
                        $images[$idx]['label'] = ZenfiImporter::IMAGE_CATEGORIES[$k] ?? 'Captura';
                        $reclassified = true;
                    }
                }
                if ($reclassified) {
                    $images = ZenfiImporter::sortImages($images);
                    $report->images = $images;
                }
            }

            // Si se subió un lote nuevo de fotos y Groq detectó métricas explícitas que el OCR determinista no cubrió, completarlas
            if ($updateMetricsFromPhotos && is_array($decoded['metricas_detectadas'] ?? null)) {
                $m = $decoded['metricas_detectadas'];
                if (!isset($ocrMetrics['puntos']) && isset($m['puntos']) && is_numeric($m['puntos'])) {
                    $pts = (int) round((float) $m['puntos']);
                    if ($pts >= 300 && $pts <= 850 && $pts !== 456 && $pts !== 760) {
                        $report->puntos = $pts;
                        $report->estatus_calificacion = ZenfiImporter::scoreLabel($pts);
                    }
                }
                foreach (['cuentas_activas', 'consultas_buro', 'alertas', 'anos_experiencia'] as $intField) {
                    if (!isset($ocrMetrics[$intField]) && isset($m[$intField]) && is_numeric($m[$intField])) {
                        $report->{$intField} = max(0, (int) round((float) $m[$intField]));
                    }
                }
                foreach (['puntualidad', 'uso_creditos'] as $pctField) {
                    if (!isset($ocrMetrics[$pctField]) && isset($m[$pctField]) && is_numeric($m[$pctField])) {
                        $report->{$pctField} = round(max(0, (float) $m[$pctField]), 2);
                    }
                }
            }

            $analysis = [
                'nivel' => $this->stripMarkdown((string) ($decoded['nivel'] ?? ZenfiImporter::scoreLabel($report->puntos))),
                'puntos_resumen' => $this->stripMarkdown((string) ($decoded['puntos_resumen'] ?? $puntosTxt)),
                'resumen_general' => $this->stripMarkdown((string) $decoded['resumen_general']),
                'imagenes_explicadas' => $imagenesExplicadas,
                'hallazgos_clave' => array_values(array_filter(array_map(
                    fn ($h): string => $this->stripMarkdown((string) $h),
                    is_array($decoded['hallazgos_clave'] ?? null) ? $decoded['hallazgos_clave'] : []
                ))),
                'recomendaciones' => array_values(array_filter(array_map(
                    fn ($r): string => $this->stripMarkdown((string) $r),
                    is_array($decoded['recomendaciones'] ?? null) ? $decoded['recomendaciones'] : []
                ))),
                'lectura_imagenes' => $ocrSource,
            ];

            $report->ai_analysis = $analysis;
            $report->ai_generated_at = now();
            $report->save();

            return [
                'ok' => true,
                'analysis' => $analysis,
                'generated_at' => $report->ai_generated_at->toIso8601String(),
                'images' => $report->images,
                'metrics' => [
                    'puntos' => $report->puntos,
                    'estatus_calificacion' => $report->estatus_calificacion,
                    'cuentas_activas' => $report->cuentas_activas,
                    'consultas_buro' => $report->consultas_buro,
                    'alertas' => $report->alertas,
                    'puntualidad' => $report->puntualidad,
                    'uso_creditos' => $report->uso_creditos,
                    'anos_experiencia' => $report->anos_experiencia,
                ],
            ];
        } catch (\Throwable $e) {
            Log::error("Error Groq análisis Zenfi {$report->clave}: " . $e->getMessage());
            $msg = str_contains($e->getMessage(), '429')
                ? 'Groq está temporalmente saturado. Reintenta en unos segundos.'
                : 'No se pudo completar el análisis con Groq (' . $e->getMessage() . ').';

            return [
                'ok' => false,
                'error' => $msg,
            ];
        }
    }

    private function findTesseractBinary(): ?string
    {
        foreach (['/usr/bin/tesseract', '/usr/local/bin/tesseract'] as $bin) {
            if (@is_executable($bin)) {
                return $bin;
            }
        }
        return null;
    }

    private function extractImageWithTesseract(string $binary, string $absPath): ?string
    {
        // Si la captura es en modo oscuro, convertir usando max(R,G,B) invertido para que números neón (rojo/rosa/morado/blanco) queden negros nítidos sobre blanco
        $ocrTarget = $absPath;
        $tempInverted = $this->prepareOcrImageIfDarkMode($absPath);
        if ($tempInverted !== null) {
            $ocrTarget = $tempInverted;
        }

        try {
            // PSM 11 (texto disperso) captura los números grandes aislados de Zenfi (ej. 501, 9%, 591%, 4) que PSM 6 suele omitir
            $cmdSparse = escapeshellarg($binary) . ' ' . escapeshellarg($ocrTarget) . ' stdout -l spa+eng --psm 11 2>/dev/null';
            $outSparse = @shell_exec($cmdSparse);
            if (!is_string($outSparse) || trim($outSparse) === '') {
                $cmdFallback = escapeshellarg($binary) . ' ' . escapeshellarg($ocrTarget) . ' stdout --psm 11 2>/dev/null';
                $outSparse = @shell_exec($cmdFallback);
            }
            if (!is_string($outSparse) || trim($outSparse) === '') {
                $cmdBlock = escapeshellarg($binary) . ' ' . escapeshellarg($ocrTarget) . ' stdout -l spa+eng --psm 6 2>/dev/null';
                $outSparse = @shell_exec($cmdBlock);
            }
            if (!is_string($outSparse) || trim($outSparse) === '') {
                return null;
            }
            $clean = trim((string) preg_replace('/\s+/', ' ', $outSparse));
            return mb_substr($clean, 0, 850);
        } finally {
            if ($tempInverted !== null) {
                @unlink($tempInverted);
            }
        }
    }

    /**
     * Detecta si una captura está en modo oscuro y genera una versión temporal de alto contraste
     * usando max(R, G, B) invertido: así el texto blanco, rojo/rosa (9%, 591%) y morado (4) queda
     * negro puro sobre fondo blanco puro para Tesseract.
     */
    private function prepareOcrImageIfDarkMode(string $absPath): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }

        $raw = @file_get_contents($absPath);
        if ($raw === false) {
            return null;
        }

        $im = @imagecreatefromstring($raw);
        if ($im === false) {
            return null;
        }

        $out = null;
        try {
            $w = imagesx($im);
            $h = imagesy($im);
            if ($w < 10 || $h < 10) {
                return null;
            }

            // Muestrear una rejilla rápida de 10x10 píxeles para medir luminosidad promedio
            $sum = 0.0;
            $samples = 0;
            for ($gx = 1; $gx <= 10; $gx++) {
                for ($gy = 1; $gy <= 10; $gy++) {
                    $rgb = imagecolorat($im, (int) (($w - 1) * $gx / 11), (int) (($h - 1) * $gy / 11));
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    $sum += (0.299 * $r + 0.587 * $g + 0.114 * $b);
                    $samples++;
                }
            }

            // Solo preprocesar si la captura es claramente oscura (< 120 de brillo promedio)
            if ($samples === 0 || ($sum / $samples) >= 120.0) {
                return null;
            }

            // Normalizar ancho a máx 720px para que el filtro pixel a pixel sea instantáneo y nítido
            $targetW = $w > 720 ? 720 : $w;
            $targetH = (int) round($h * ($targetW / $w));
            $out = imagecreatetruecolor($targetW, $targetH);
            imagecopyresampled($out, $im, 0, 0, 0, 0, $targetW, $targetH, $w, $h);

            // Convertir con max(R, G, B) invertido: preserva rojo/rosa/morado neón como texto oscuro nítido
            for ($y = 0; $y < $targetH; $y++) {
                for ($x = 0; $x < $targetW; $x++) {
                    $rgb = imagecolorat($out, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    $peak = max($r, $g, $b);
                    // Fondo oscuro (< 95) -> blanco puro (255); texto brillante (>= 95) -> oscuro invertido
                    $gray = $peak < 95 ? 255 : max(0, (int) round(255 - (($peak - 75) * 1.45)));
                    $color = ($gray << 16) | ($gray << 8) | $gray;
                    imagesetpixel($out, $x, $y, $color);
                }
            }

            $tmp = tempnam(sys_get_temp_dir(), 'zenfi_ocr_');
            if ($tmp === false) {
                return null;
            }
            $pngPath = $tmp . '.png';
            @unlink($tmp);

            if (!@imagepng($out, $pngPath)) {
                return null;
            }

            return $pngPath;
        } finally {
            unset($out, $im);
        }
    }

    private function extractImageWithGroqVision(string $apiKey, string $visionModel, string $absPath, string $label): ?string
    {
        $raw = @file_get_contents($absPath);
        if ($raw === false) {
            return null;
        }
        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
        $dataUrl = "data:{$mime};base64," . base64_encode($raw);

        try {
            $resp = Http::withToken($apiKey)
                ->timeout(30)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => $visionModel,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => [
                                [
                                    'type' => 'text',
                                    'text' => "Transcribe de forma breve y exacta los datos clave de esta captura de Zenfi ({$label}): puntaje, porcentajes, otorgantes/bancos, alertas y fechas visibles. Sin Markdown.",
                                ],
                                [
                                    'type' => 'image_url',
                                    'image_url' => ['url' => $dataUrl],
                                ],
                            ],
                        ],
                    ],
                    'temperature' => 0.1,
                    'max_tokens' => 300,
                ]);
            if ($resp->successful()) {
                $txt = $resp->json('choices.0.message.content');
                if (is_string($txt) && trim($txt) !== '') {
                    return $this->stripMarkdown($txt);
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Vision Groq falló en {$absPath}: " . $e->getMessage());
        }

        return null;
    }

    private function stripMarkdown(string $text): string
    {
        $clean = str_replace(['**', '__', '###', '##', '`'], '', $text);
        return trim((string) preg_replace('/[ \t]+/', ' ', $clean));
    }
}
