<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\ZenfiReport;
use App\Services\ZenfiImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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

        // Clasificación automática por contenido OCR de Zenfi (portada con tarjetas abajo + subpantallas con "Impacto en tu calificación")
        $this->assertSame('calificacion', ZenfiImporter::classifyImageByText('Debes mejorar tu calificación crediticia 501 Actualizar ahora ¿De qué se compone tu calificación? Puntualidad 9% Uso de tus créditos 591%'));
        $this->assertSame('alertas', ZenfiImporter::classifyImageByText('Alertas 3 pueden indicar un robo de identidad Se registró un nuevo teléfono'));
        $this->assertSame('puntualidad', ZenfiImporter::classifyImageByText('Puntualidad Impacto en tu calificación: ALTO 91% Mejorable Es el % de pagos que has realizado a tiempo'));
        $this->assertSame('uso_creditos', ZenfiImporter::classifyImageByText('Uso de tus créditos Impacto en tu calificación: ALTO 591% Malo Es el % del saldo utilizado en tus tarjetas'));
        $this->assertSame('experiencia', ZenfiImporter::classifyImageByText('Años de experiencia Impacto en tu calificación: MEDIO 4 Regular'));
        $this->assertSame('cuentas_activas', ZenfiImporter::classifyImageByText('Cuentas activas Impacto en tu calificación: BAJO 12 Excelente'));
        $this->assertSame('consultas_buro', ZenfiImporter::classifyImageByText('Consultas a Buró Impacto en tu calificación: BAJO 20 Mejorable'));

        // Extracción determinista de métricas ignorando rangos fijos de Zenfi (456/760, 0-96%, 0-30%, 0-3)
        $extracted = ZenfiImporter::extractMetricsFromOcr([
            ['category' => 'calificacion', 'ocr_text' => 'Debes mejorar tu calificación crediticia Tu calificación: 501 456 760 Actualizar ahora'],
            ['category' => 'puntualidad', 'ocr_text' => 'Puntualidad Impacto en tu calificación: ALTO 9% Mejorable 0 - 96% 97 - 98% 99% o más'],
            ['category' => 'uso_creditos', 'ocr_text' => 'Uso de tus créditos Impacto en tu calificación: ALTO 591% Malo 0 - 30% 31 - 50% 51% o más'],
            ['category' => 'experiencia', 'ocr_text' => 'Años de experiencia Impacto en tu calificación: MEDIO 4 Regular 0 - 3 4 - 7 8 o más'],
            ['category' => 'cuentas_activas', 'ocr_text' => 'Cuentas activas Impacto en tu calificación: BAJO 13 Excelente'],
            ['category' => 'consultas_buro', 'ocr_text' => 'Consultas a Buró Impacto en tu calificación: BAJO 6 Mejorable'],
            ['category' => 'alertas', 'ocr_text' => 'Alertas No tienes alertas registradas'],
        ]);

        $this->assertSame(501, $extracted['puntos']);
        $this->assertSame(9.0, $extracted['puntualidad']);
        $this->assertSame(591.0, $extracted['uso_creditos']);
        $this->assertSame(4, $extracted['anos_experiencia']);
        $this->assertSame(13, $extracted['cuentas_activas']);
        $this->assertSame(6, $extracted['consultas_buro']);
        $this->assertSame(0, $extracted['alertas']);
    }

    public function test_bulk_upload_auto_classifies_and_analyzes_zenfi_images(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $report = ZenfiReport::create([
            'clave' => '0099',
            'nombre_completo' => 'Afiliado Lote Demo',
            'images' => [],
        ]);

        config()->set('services.groq.key', 'test-groq-key');
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'nivel' => 'Bueno',
                                'puntos_resumen' => 'Puntaje detectado de 685 puntos.',
                                'resumen_general' => 'Perfil crediticio saludable con puntualidad de 98%.',
                                'metricas_detectadas' => [
                                    'puntos' => 685,
                                    'alertas' => 1,
                                    'puntualidad' => 98,
                                    'uso_creditos' => 22,
                                ],
                                'imagenes_explicadas' => [
                                    [
                                        'archivo' => 'IMG_001.jpg',
                                        'categoria_clave' => 'calificacion',
                                        'categoria' => 'Calificación General',
                                        'explicacion' => 'Muestra calificación de 685 puntos.',
                                    ],
                                    [
                                        'archivo' => '0099 Alertas.jpg',
                                        'categoria_clave' => 'alertas',
                                        'categoria' => 'Alertas de Buró',
                                        'explicacion' => 'Muestra 1 alerta registrada.',
                                    ],
                                ],
                                'hallazgos_clave' => ['1 alerta pendiente'],
                                'recomendaciones' => ['Revisar la alerta en Zenfi'],
                            ], JSON_UNESCAPED_UNICODE),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $f1 = UploadedFile::fake()->image('IMG_001.jpg', 400, 700);
        $f2 = UploadedFile::fake()->image('0099 Alertas.jpg', 400, 700);

        $this->actingAs($user)
            ->postJson(route('concentrados.observaciones-financieras.upload-image', $report->id), [
                'images' => [$f1, $f2],
                'replace_existing' => true,
                'auto_analyze' => true,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('uploaded_count', 2)
            ->assertJsonPath('metrics.puntos', 685)
            ->assertJsonPath('analysis.nivel', 'Bueno');

        $report->refresh();
        $this->assertCount(2, $report->images);
        // IMG_001.jpg sin nombre descriptivo debe quedar reclasificada a 'calificacion' gracias a Groq
        $categories = array_column($report->images, 'category');
        $this->assertContains('calificacion', $categories);
        $this->assertContains('alertas', $categories);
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
