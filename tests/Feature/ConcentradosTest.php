<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\MpTerminal;
use App\Models\User;
use App\Services\BancosExcelImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConcentradosTest extends TestCase
{
    use RefreshDatabase;

    public function test_concentrados_routes_render_with_expected_totals(): void
    {
        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);

        Client::create([
            'user_id' => $user->id,
            'clave' => '0001',
            'tipo_persona' => 'fisica',
            'razon_social' => 'Afiliado Prueba',
            'bancos' => [
                [
                    'banco' => 'BANORTE',
                    'producto' => 'Cuenta Nomina 1',
                    'categoria' => 'debito',
                    'abierta' => true,
                    'cuenta_clabe' => '072308013736232704',
                    'saldo' => 1500.50,
                    'tiene_tdc' => false,
                ],
                [
                    'banco' => 'BANAMEX',
                    'producto' => '001 Tarjeta de Credito Joy Banamex',
                    'categoria' => 'tdc',
                    'abierta' => true,
                    'tiene_tdc' => true,
                    'fecha_corte' => 15,
                    'fecha_pago' => 5,
                    'limite' => 10000.00,
                    'disponible' => 2500.00,
                    'adeudo_pago' => 7500.00,
                    'pago_minimo' => 500.00,
                ],
            ],
        ]);

        MpTerminal::create([
            'folio' => '0001',
            'serie' => 'N950TEST0001',
            'nombre' => 'Afiliado Prueba',
            'pago_corte_1' => 150.00,
            'pago_corte_2' => 100.00,
            'hitos' => [
                'base_100' => ['cumplido' => true, 'importe' => 150.00, 'fecha' => '2026-09-01'],
                'nc_100' => ['cumplido' => true, 'importe' => 100.00, 'fecha' => '2026-09-01'],
            ],
        ]);

        $this->actingAs($user)->get(route('concentrados.saldos'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Concentrados/Saldos')
                ->where('totales.debitos_cuentas', 1500.5)
                ->where('totales.disponible_creditos', 2500)
                ->where('totales.disponible_total', 4000.5)
                ->where('totales.adeudo_total', 7500)
                ->where('totales.neto', -3499.5)
            );

        $this->actingAs($user)->get(route('concentrados.bancos'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Concentrados/Bancos')
                ->has('bankGroups', 2)
                ->has('rows', 1)
                ->where('rows.0.cells.BANORTE||Nomina 1.si', true)
                ->where('rows.0.cells.BANAMEX||TDC.si', true)
            );

        $this->actingAs($user)->get(route('concentrados.cortes-pagos'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Concentrados/CortesPagos')
                ->has('tdcRows', 1)
                ->has('cpRows', 0)
            );

        $this->actingAs($user)->get(route('concentrados.terminales'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Concentrados/Terminales')
                ->has('terminals', 1)
            );

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('financial.debitos_cuentas', 1500.5)
                ->where('financial.adeudo_total', 7500)
                ->where('terminals.total', 1)
                ->where('stats.total_clients', 1)
            );
    }

    public function test_terminal_crud_and_verificacion_math(): void
    {
        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);

        $this->actingAs($user)->post(route('concentrados.terminales.store'), [
            'folio' => '0099',
            'serie' => 'N950CRUD0099',
            'nombre' => 'Negocio Demo',
            'pago_corte_1' => 150,
            'pago_corte_2' => 0,
            'hitos' => [
                'base_100' => ['cumplido' => true, 'importe' => 150, 'fecha' => '2026-09-10'],
                'nc_100' => ['cumplido' => true, 'importe' => 100, 'fecha' => '2026-09-10'],
            ],
        ])->assertRedirect();

        $terminal = MpTerminal::where('serie', 'N950CRUD0099')->firstOrFail();
        $this->assertEquals(150.0, $terminal->total_pagado);
        $this->assertEquals(250.0, $terminal->total_hitos);
        $this->assertEquals(-100.0, $terminal->verificacion);
    }

    public function test_zip_parser_reads_real_archive_if_present(): void
    {
        $importer = new BancosExcelImporter();
        $source = $importer->resolveDefaultSource();

        if ($source === null) {
            $this->markTestSkipped('ZIP de Excel no presente en la raíz del proyecto.');
        }

        $parsed = $importer->parseSource($source);
        $this->assertGreaterThanOrEqual(71, count($parsed['clients']));
        $this->assertGreaterThanOrEqual(40, count($parsed['terminals']));
    }

    public function test_clients_index_defaults_to_consecutive_clave_and_supports_sorting(): void
    {
        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);

        Client::create(['user_id' => $user->id, 'clave' => '0010', 'tipo_persona' => 'fisica', 'razon_social' => 'Carlos Perez']);
        Client::create(['user_id' => $user->id, 'clave' => '0001', 'tipo_persona' => 'fisica', 'razon_social' => 'Zulema Lopez']);
        Client::create(['user_id' => $user->id, 'clave' => '0002', 'tipo_persona' => 'fisica', 'razon_social' => 'Ana Garcia']);

        $this->actingAs($user)->get(route('clients.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('clients.data.0.clave', '0001')
                ->where('clients.data.1.clave', '0002')
                ->where('clients.data.2.clave', '0010')
            );

        $this->actingAs($user)->get(route('clients.index', ['sort' => 'clave', 'direction' => 'desc']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('clients.data.0.clave', '0010'));

        $this->actingAs($user)->get(route('clients.index', ['sort' => 'razon_social', 'direction' => 'asc']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('clients.data.0.razon_social', 'Ana Garcia'));

        $this->actingAs($user)->get(route('clients.index', ['sort' => 'razon_social', 'direction' => 'desc']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('clients.data.0.razon_social', 'Zulema Lopez'));
    }

    public function test_dashboard_affiliate_ai_summary_identifies_missing_banks_and_documents(): void
    {
        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);

        $c1 = Client::create([
            'user_id' => $user->id,
            'clave' => '0001',
            'tipo_persona' => 'fisica',
            'razon_social' => 'Afiliado Uno',
            'bancos' => [
                ['banco' => 'BANORTE', 'producto' => 'Cuenta Nomina 1', 'categoria' => 'debito', 'abierta' => true],
            ],
        ]);
        Client::create([
            'user_id' => $user->id,
            'clave' => '0002',
            'tipo_persona' => 'fisica',
            'razon_social' => 'Afiliado Dos',
            'bancos' => [
                ['banco' => 'BANAMEX', 'producto' => 'Cuenta Nomina', 'categoria' => 'debito', 'abierta' => true],
            ],
        ]);

        ClientDocument::create([
            'client_id' => $c1->id,
            'user_id' => $user->id,
            'document_type' => 'ine',
            'title' => 'INE / Identificación',
            'file_path' => 'expedientes/test/ine.pdf',
            'file_name' => 'INE.pdf',
            'file_extension' => 'pdf',
            'file_size' => 1024,
            'year' => 2026,
            'month' => 11,
        ]);

        config()->set('services.groq.key', 'test-groq-key');
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'estado' => 'Atención prioritaria',
                                'resumen_ejecutivo' => 'El afiliado requiere abrir BANAMEX y completar 8 documentos.',
                                'analisis_bancos' => 'Cuenta con BANORTE y le falta BANAMEX entre los principales.',
                                'analisis_expediente' => 'Solo cuenta con INE cargada en 2026-11.',
                                'proximos_pasos' => [
                                    'Tramitar cuenta en BANAMEX',
                                    'Recopilar los 8 documentos faltantes',
                                    'Validar expediente en el sistema',
                                ],
                            ], JSON_UNESCAPED_UNICODE),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson(route('dashboard.affiliate-summary'), ['clave' => '1'])
            ->assertOk()
            ->assertJsonPath('client.clave', '0001')
            ->assertJsonPath('bancos_faltantes.0.banco', 'BANAMEX')
            ->assertJsonPath('bancos_principales_faltantes.0.banco', 'BANAMEX')
            ->assertJsonPath('ai_structured.estado', 'Atención prioritaria')
            ->assertJsonCount(3, 'ai_structured.proximos_pasos')
            ->assertJsonCount(1, 'documentos_tiene')
            ->assertJsonCount(8, 'documentos_faltantes')
            ->assertJsonPath('ai_used', true);

        $this->actingAs($user)
            ->postJson(route('dashboard.affiliate-summary'), ['clave' => '9999'])
            ->assertNotFound();
    }
}
