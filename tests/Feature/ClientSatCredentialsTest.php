<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientSatCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_fiel_and_csd_privately_with_encrypted_passwords_and_downloads(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $client = Client::create([
            'user_id' => $user->id,
            'razon_social' => 'AFILIADO SAT PRUEBA',
            'rfc' => 'XAXX010101000',
        ]);

        // Rechaza extensión inválida
        $this->actingAs($user)
            ->post(route('clients.sat-credentials.store', ['client' => $client->id, 'type' => 'fiel']), [
                'cer_file' => UploadedFile::fake()->create('malo.txt', 10),
            ])
            ->assertSessionHasErrors('cer_file');

        // Sube FIEL (.cer + .key + contraseña)
        $this->actingAs($user)
            ->post(route('clients.sat-credentials.store', ['client' => $client->id, 'type' => 'fiel']), [
                'cer_file' => UploadedFile::fake()->create('fiel_demo.cer', 10),
                'key_file' => UploadedFile::fake()->create('fiel_demo.key', 10),
                'password' => 'ClaveFiel2026!',
            ])
            ->assertSessionHasNoErrors();

        // Sube CSD (.cer + .key + contraseña)
        $this->actingAs($user)
            ->post(route('clients.sat-credentials.store', ['client' => $client->id, 'type' => 'csd']), [
                'cer_file' => UploadedFile::fake()->create('csd_demo.cer', 10),
                'key_file' => UploadedFile::fake()->create('csd_demo.key', 10),
                'password' => 'ClaveCsd2026!',
            ])
            ->assertSessionHasNoErrors();

        $client->refresh();

        // Archivos en disco privado (local), nunca en public
        Storage::disk('local')->assertExists($client->fiel_cer_path);
        Storage::disk('local')->assertExists($client->fiel_key_path);
        Storage::disk('local')->assertExists($client->csd_cer_path);
        Storage::disk('local')->assertExists($client->csd_key_path);
        Storage::disk('public')->assertMissing($client->fiel_key_path);

        // Contraseñas cifradas en BD y legibles vía cast
        $rawRow = DB::table('clients')->where('id', $client->id)->first();
        $this->assertNotSame('ClaveFiel2026!', $rawRow->fiel_password);
        $this->assertNotSame('ClaveCsd2026!', $rawRow->csd_password);
        $this->assertSame('ClaveFiel2026!', $client->fiel_password);
        $this->assertSame('ClaveCsd2026!', $client->csd_password);

        // Descarga autorizada
        $this->actingAs($user)
            ->get(route('clients.sat-credentials.download', ['client' => $client->id, 'type' => 'fiel', 'fileKind' => 'key']))
            ->assertOk();

        // Eliminación limpia solo FIEL y conserva CSD
        $fielCerPath = $client->fiel_cer_path;
        $fielKeyPath = $client->fiel_key_path;
        $this->actingAs($user)
            ->delete(route('clients.sat-credentials.destroy', ['client' => $client->id, 'type' => 'fiel']))
            ->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($fielCerPath);
        Storage::disk('local')->assertMissing($fielKeyPath);
        Storage::disk('local')->assertExists($client->csd_cer_path);

        $client->refresh();
        $this->assertNull($client->fiel_cer_path);
        $this->assertNull($client->fiel_password);
        $this->assertSame('ClaveCsd2026!', $client->csd_password);
    }
}
