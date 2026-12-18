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

    public function test_can_upload_large_bank_contract_in_chunks_and_reject_invalid_upload_id(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $client = Client::create([
            'user_id' => $user->id,
            'razon_social' => 'AFILIADO CHUNK',
            'rfc' => 'XAXX010101000',
            'bancos' => [
                ['banco' => 'BANORTE', 'producto' => 'Nomina 1', 'categoria' => 'debito', 'abierta' => true],
            ],
        ]);

        // Rechaza upload_id con path traversal
        $this->actingAs($user)
            ->postJson(route('clients.bancos.contratos.chunk', ['client' => $client->id, 'bankIndex' => 0]), [
                'upload_id' => '../../hack',
                'chunk_index' => 0,
                'total_chunks' => 1,
                'file_name' => 'contrato.pdf',
                'chunk' => UploadedFile::fake()->createWithContent('part0', '%PDF-1.4'),
            ])
            ->assertStatus(422);

        $uploadId = 'testupload123456';
        $part1 = "%PDF-1.4\nParte1-";
        $part2 = "Parte2-%%EOF";

        // Bloque 0 de 2
        $this->actingAs($user)
            ->postJson(route('clients.bancos.contratos.chunk', ['client' => $client->id, 'bankIndex' => 0]), [
                'upload_id' => $uploadId,
                'chunk_index' => 0,
                'total_chunks' => 2,
                'file_name' => 'contrato_2gb.pdf',
                'chunk' => UploadedFile::fake()->createWithContent('c0.part', $part1),
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'done' => false]);

        // Bloque 1 de 2 (ensambla y guarda)
        $this->actingAs($user)
            ->postJson(route('clients.bancos.contratos.chunk', ['client' => $client->id, 'bankIndex' => 0]), [
                'upload_id' => $uploadId,
                'chunk_index' => 1,
                'total_chunks' => 2,
                'file_name' => 'contrato_2gb.pdf',
                'chunk' => UploadedFile::fake()->createWithContent('c1.part', $part2),
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'done' => true]);

        $client->refresh();
        $contratos = $client->bancos[0]['contratos'] ?? [];
        $this->assertCount(1, $contratos);
        $this->assertSame('contrato_2gb.pdf', $contratos[0]['name']);
        $this->assertSame(strlen($part1 . $part2), $contratos[0]['size']);
        Storage::disk('public')->assertExists($contratos[0]['path']);
        $this->assertSame($part1 . $part2, Storage::disk('public')->get($contratos[0]['path']));
    }
}
