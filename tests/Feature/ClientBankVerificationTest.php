<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientBankVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploading_bank_access_image_marks_bank_ready_to_deposit_and_shows_in_matrix(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $client = Client::create([
            'user_id' => $admin->id,
            'clave' => '0007',
            'razon_social' => 'AFILIADO PRUEBA BANCA',
            'rfc' => 'XAXX010101000',
            'tipo_persona' => 'fisica',
            'bancos' => [
                [
                    'banco' => 'BANORTE',
                    'producto' => 'Nomina 1',
                    'categoria' => 'debito',
                    'abierta' => true,
                    'cuenta_clabe' => '072308013736318288',
                ],
            ],
        ]);

        // Subir captura de verificación de acceso a banca
        $image = UploadedFile::fake()->image('acceso_banorte.png', 800, 600);
        $response = $this->actingAs($admin)->postJson(
            route('clients.bancos.verificacion.store', ['client' => $client->id, 'bankIndex' => 0]),
            ['image' => $image]
        );

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('lista_para_depositar', true);

        $client->refresh();
        $savedPath = $client->bancos[0]['verificacion_banca']['path'] ?? null;
        $this->assertNotNull($savedPath);
        $this->assertTrue((bool) ($client->bancos[0]['lista_para_depositar'] ?? false));
        Storage::disk('public')->assertExists($savedPath);

        // Matriz de bancos refleja lista_para_depositar = true
        $this->actingAs($admin)
            ->get(route('concentrados.bancos'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Concentrados/Bancos')
                ->where('rows.0.cells.BANORTE||Nomina 1.lista_para_depositar', true)
            );

        // Eliminar verificación borra archivo y quita marca
        $this->actingAs($admin)->deleteJson(
            route('clients.bancos.verificacion.destroy', ['client' => $client->id, 'bankIndex' => 0])
        )
            ->assertOk()
            ->assertJsonPath('lista_para_depositar', false);

        $client->refresh();
        $this->assertNull($client->bancos[0]['verificacion_banca']);
        $this->assertFalse((bool) $client->bancos[0]['lista_para_depositar']);
        Storage::disk('public')->assertMissing($savedPath);
    }
}
