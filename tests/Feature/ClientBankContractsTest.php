<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientBankContractsTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_upload_view_and_delete_pdf_and_docx_bank_contracts(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $client = Client::create([
            'user_id' => $user->id,
            'razon_social' => 'AFILIADO PRUEBA',
            'rfc' => 'XAXX010101000',
            'bancos' => [
                ['banco' => 'BBVA', 'producto' => 'Cuenta Nomina', 'categoria' => 'debito', 'abierta' => true],
            ],
        ]);

        // Crear un .docx mínimo válido
        $tmpDocx = tempnam(sys_get_temp_dir(), 'docx_') . '.docx';
        $zip = new \ZipArchive();
        $zip->open($tmpDocx, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Contrato Bancario BBVA</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        $pdfFile = UploadedFile::fake()->create('contrato_bbva.pdf', 1024, 'application/pdf');
        $docxFile = new UploadedFile($tmpDocx, 'anexo_bbva.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        $this->actingAs($user)
            ->postJson(route('clients.bancos.contratos.store', ['client' => $client->id, 'bankIndex' => 0]), [
                'files' => [$pdfFile, $docxFile],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $client->refresh();
        $contratos = $client->bancos[0]['contratos'] ?? [];
        $this->assertCount(2, $contratos);
        Storage::disk('public')->assertExists($contratos[0]['path']);
        Storage::disk('public')->assertExists($contratos[1]['path']);

        // Visualizar PDF inline
        $this->actingAs($user)
            ->get(route('clients.bancos.contratos.view', ['client' => $client->id, 'bankIndex' => 0, 'contractIndex' => 0]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Visualizar DOCX (PDF vía LibreOffice o vista HTML fallback)
        $this->actingAs($user)
            ->get(route('clients.bancos.contratos.view', ['client' => $client->id, 'bankIndex' => 0, 'contractIndex' => 1]))
            ->assertOk();

        // Eliminar contrato 0 y verificar que se borra el archivo físico
        $removedPath = $contratos[0]['path'];
        $this->actingAs($user)
            ->deleteJson(route('clients.bancos.contratos.destroy', ['client' => $client->id, 'bankIndex' => 0, 'contractIndex' => 0]))
            ->assertOk()
            ->assertJson(['success' => true]);

        Storage::disk('public')->assertMissing($removedPath);
        $client->refresh();
        $this->assertCount(1, $client->bancos[0]['contratos']);

        @unlink($tmpDocx);
    }
}
