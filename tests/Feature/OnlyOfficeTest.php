<?php

namespace Tests\Feature;

use App\Http\Controllers\OnlyOfficeController;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OnlyOfficeTest extends TestCase
{
    use RefreshDatabase;

    private function createDocFixture(): array
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'rol' => User::ROL_ADMIN,
            'activo' => true,
        ]);

        $client = Client::create([
            'clave' => '0001',
            'rfc' => 'XAXX010101000',
            'razon_social' => 'Afiliado Word SA',
            'regimen_fiscal' => '601',
            'cp' => '42000',
            'calle' => 'Juarez',
            'colonia' => 'Centro',
            'municipio' => 'Pachuca',
            'estado' => 'Hidalgo',
            'user_id' => $admin->id,
        ]);

        $fakeDocx = "PK\x03\x04fake-original-docx-content";
        Storage::disk('public')->put('clients/1/hoja_membretada.docx', $fakeDocx);

        $doc = ClientDocument::create([
            'client_id' => $client->id,
            'user_id' => $admin->id,
            'document_type' => 'hoja_membretada_docx',
            'title' => 'Hoja Membretada (Word)',
            'file_path' => 'clients/1/hoja_membretada.docx',
            'file_name' => 'Hoja Membretada.docx',
            'file_extension' => 'docx',
            'file_size' => strlen($fakeDocx),
            'year' => 2026,
            'month' => 12,
        ]);

        config([
            'services.onlyoffice.url' => 'https://admin.cinsdei.com/onlyoffice',
            'services.onlyoffice.internal_url' => 'http://127.0.0.1:8088',
            'services.onlyoffice.jwt_secret' => 'test-super-secret-jwt-key-32-chars',
            'services.onlyoffice.app_url' => 'https://admin.cinsdei.com',
        ]);

        return [$admin, $client, $doc];
    }

    public function test_config_generates_valid_signed_jwt_and_serves_docx(): void
    {
        [$admin, , $doc] = $this->createDocFixture();

        $res = $this->actingAs($admin)
            ->getJson(route('onlyoffice.documents.config', $doc) . '?theme=dark')
            ->assertOk()
            ->assertJsonPath('canEdit', true)
            ->assertJsonPath('config.documentType', 'word')
            ->assertJsonPath('config.document.fileType', 'docx')
            ->assertJsonPath('config.editorConfig.customization.uiTheme', 'theme-dark');

        $token = $res->json('config.token');
        $decoded = OnlyOfficeController::decodeJwt($token, 'test-super-secret-jwt-key-32-chars');
        $this->assertNotNull($decoded);
        $this->assertSame('Hoja Membretada.docx', $decoded['document']['title']);

        // Extraer token del endpoint de descarga y verificar streaming
        $fileUrl = $res->json('config.document.url');
        $path = parse_url($fileUrl, PHP_URL_PATH);
        $this->get($path)->assertOk();

        // Token manipulado debe ser rechazado
        $this->get('/onlyoffice/file/invalid.jwt.token')->assertForbidden();
    }

    public function test_callback_saves_edited_docx_and_blocks_ssrf_hosts(): void
    {
        [$admin, , $doc] = $this->createDocFixture();
        $secret = 'test-super-secret-jwt-key-32-chars';

        $fileToken = OnlyOfficeController::encodeJwt([
            'purpose' => 'onlyoffice_file',
            'kind' => 'document',
            'document_id' => $doc->id,
            'client_id' => $doc->client_id,
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'exp' => time() + 3600,
        ], $secret);

        // 1. Callback sin JWT debe rechazarse con 403
        $this->postJson(route('onlyoffice.callback', $fileToken), ['status' => 2, 'url' => 'https://admin.cinsdei.com/onlyoffice/cache/new.docx'])
            ->assertForbidden();

        // 2. Callback con host malicioso (SSRF) debe bloquearse con 403
        $evilPayload = ['status' => 2, 'url' => 'https://evil.example.com/pwn.docx'];
        $evilJwt = OnlyOfficeController::encodeJwt(['payload' => $evilPayload], $secret);
        $this->postJson(route('onlyoffice.callback', $fileToken), $evilPayload, ['Authorization' => "Bearer {$evilJwt}"])
            ->assertForbidden();

        // 3. Callback válido con status=2 descarga vía internal_url y actualiza el archivo en disco
        $updatedBytes = "PK\x03\x04updated-word-bytes-from-onlyoffice";
        Http::fake([
            'http://127.0.0.1:8088/cache/files/edited.docx' => Http::response($updatedBytes, 200),
        ]);

        $validPayload = [
            'status' => 2,
            'url' => 'https://admin.cinsdei.com/onlyoffice/cache/files/edited.docx',
        ];
        $validJwt = OnlyOfficeController::encodeJwt(['payload' => $validPayload], $secret);

        $this->postJson(route('onlyoffice.callback', $fileToken), $validPayload, ['Authorization' => "Bearer {$validJwt}"])
            ->assertOk()
            ->assertJson(['error' => 0]);

        $doc->refresh();
        $this->assertSame(strlen($updatedBytes), $doc->file_size);
        $this->assertSame($updatedBytes, Storage::disk('public')->get($doc->file_path));
    }
}
