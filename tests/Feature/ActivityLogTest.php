<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_middleware_records_file_uploads_edits_and_never_logs_passwords(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Luis Admin',
            'rol' => User::ROL_ADMIN,
        ]);

        $client = Client::create([
            'user_id' => $admin->id,
            'clave' => '0007',
            'razon_social' => 'ELIZABETH OSORIO MARIANO',
            'rfc' => 'OOME950302HEA',
            'tipo_persona' => 'fisica',
            'bancos' => [
                ['banco' => 'BANORTE', 'producto' => 'Nomina 1', 'categoria' => 'debito', 'abierta' => true],
            ],
        ]);

        // 1. Subir documento a expediente
        $this->actingAs($admin)->post(route('clients.documents.store', $client), [
            'document_type' => 'constancia_fiscal',
            'file' => UploadedFile::fake()->create('CSF_2026.pdf', 120, 'application/pdf'),
            'year' => 2026,
            'month' => 12,
        ])->assertRedirect();

        // 2. Subir verificación de acceso banca
        $this->actingAs($admin)->postJson(
            route('clients.bancos.verificacion.store', ['client' => $client->id, 'bankIndex' => 0]),
            ['image' => UploadedFile::fake()->image('banorte_ok.png')]
        )->assertOk();

        // 3. Guardar contraseña SAT (no debe aparecer en la bitácora)
        $this->actingAs($admin)->post(route('clients.sat-credentials.store', [$client, 'fiel']), [
            'password' => 'ClaveUltraSecreta999',
        ])->assertRedirect();

        $logs = ActivityLog::orderBy('id')->get();
        $this->assertGreaterThanOrEqual(3, $logs->count());

        $docLog = $logs->firstWhere('module', 'Expedientes');
        $this->assertNotNull($docLog);
        $this->assertSame('Luis Admin', $docLog->user_name);
        $this->assertSame($client->id, $docLog->client_id);
        $this->assertStringContainsString('CSF_2026.pdf', $docLog->description);

        $verifLog = $logs->firstWhere('module', 'Bancos');
        $this->assertNotNull($verifLog);
        $this->assertStringContainsString('Lista para depositar', $verifLog->description);

        $satLog = $logs->firstWhere('module', 'SAT (FIEL/CSD)');
        $this->assertNotNull($satLog);
        $this->assertStringNotContainsString('ClaveUltraSecreta999', json_encode($satLog->toArray()));

        // La vista /bitacora funciona para admin y bloquea a usuarios sin audit.view
        $this->actingAs($admin)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Audit/Index')
                ->where('summary.total_hoy', $logs->count())
            );

        $vendedor = User::factory()->create(['rol' => User::ROL_VENDEDOR]);
        $this->actingAs($vendedor)
            ->get(route('audit.index'))
            ->assertForbidden();
    }
}
