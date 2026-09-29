<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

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
        $model = config('services.groq.model', 'llama-3.3-70b-versatile');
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
}
