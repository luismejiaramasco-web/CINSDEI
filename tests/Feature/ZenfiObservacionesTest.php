<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\ZenfiReport;
use App\Services\ZenfiImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZenfiObservacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_zenfi_image_classifier_covers_all_categories(): void
    {
        $this->assertSame('calificacion', ZenfiImporter::classifyImage('0046.jpeg'));
        $this->assertSame('calificacion', ZenfiImporter::classifyImage('0052..jpeg'));
        $this->assertSame('alertas', ZenfiImporter::classifyImage('0046 Alertas.jpeg'));
        $this->assertSame('puntualidad', ZenfiImporter::classifyImage('0001  Puntulidad.jpeg'));
        $this->assertSame('uso_creditos', ZenfiImporter::classifyImage('0046 Uso de creditos.jpeg'));
        $this->assertSame('experiencia', ZenfiImporter::classifyImage('0046 Años de experiencias.jpeg'));
        $this->assertSame('cuentas_activas', ZenfiImporter::classifyImage('0040 Cuentas activas.jpeg'));
        $this->assertSame('consultas_buro', ZenfiImporter::classifyImage('0027 Consultas de buro.jpeg'));
        $this->assertSame('detalle_otorgante', ZenfiImporter::classifyImage('FINANCIERA/0003.jpeg'));
    }

    public function test_observaciones_financieras_renders_updates_and_analyzes_with_groq(): void
    {
        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $client = Client::create([
            'user_id' => $user->id,
            'clave' => '0046',
            'tipo_persona' => 'fisica',
            'razon_social' => 'Afiliado Zenfi Demo',
        ]);

        $report = ZenfiReport::create([
            'client_id' => $client->id,
            'clave' => '0046',
            'nombre_completo' => 'Afiliado Zenfi Demo',
            'fecha_consulta' => '2026-12-03',
            'puntos' => 670,
            'estatus_calificacion' => 'Buena',
            'cuentas_activas' => 1,
            'consultas_buro' => 4,
            'alertas' => 3,
            'puntualidad' => 94.0,
            'uso_creditos' => 0.0,
            'anos_experiencia' => 5,
            'images' => [
                [
                    'path' => 'zenfi/0046/01_0046.jpeg',
                    'file_name' => '0046.jpeg',
                    'category' => 'calificacion',
                    'label' => 'Calificación General',
                    'size' => 74037,
                    'ocr_text' => 'Tu calificación 670, Alertas 3, Puntualidad 94%',
                ],
            ],
        ]);

        $this->actingAs($user)
            ->get(route('concentrados.observaciones-financieras'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Concentrados/ObservacionesFinancieras')
                ->has('reports', 1)
                ->where('reports.0.puntos', 670)
            );

        config()->set('services.groq.key', 'test-groq-key');
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'nivel' => 'Bueno',
                                'puntos_resumen' => 'El afiliado tiene 670 puntos en escala Zenfi (buena calificación).',
                                'resumen_general' => 'Buen puntaje con uso de crédito excelente (0%), pero requiere atender 3 alertas y elevar puntualidad del 94% al 99%.',
                                'imagenes_explicadas' => [
                                    [
                                        'archivo' => '0046.jpeg',
                                        'categoria' => 'Calificación General',
                                        'explicacion' => 'Muestra el puntaje de 670 puntos, 3 alertas activas y 94% de puntualidad.',
                                    ],
                                ],
                                'hallazgos_clave' => [
                                    '3 alertas activas en Buró pendientes de revisión',
                                    'Puntualidad en 94% debajo del rango excelente (99%+)',
                                ],
                                'recomendaciones' => [
                                    'Revisar y validar las 3 alertas en Zenfi para descartar robo de identidad',
                                    'Mantener pagos puntuales los próximos 6 meses para subir puntualidad arriba de 98%',
                                ],
                            ], JSON_UNESCAPED_UNICODE),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson(route('concentrados.observaciones-financieras.analyze', $report->id))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('analysis.nivel', 'Bueno')
            ->assertJsonCount(1, 'analysis.imagenes_explicadas')
            ->assertJsonCount(2, 'analysis.recomendaciones');

        $report->refresh();
        $this->assertNotNull($report->ai_analysis);
        $this->assertSame('Bueno', $report->ai_analysis['nivel']);

        $this->actingAs($user)
            ->put(route('concentrados.observaciones-financieras.update', $report->id), [
                'puntos' => 705,
                'alertas' => 0,
            ])
            ->assertRedirect();

        $report->refresh();
        $this->assertSame(705, $report->puntos);
        $this->assertSame(0, $report->alertas);
    }
}
