<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\User;
use App\Services\MunicipiosDocumentsImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MunicipiosDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_municipios_zip_parser_classifies_all_files_without_unmapped(): void
    {
        $importer = new MunicipiosDocumentsImporter();
        $source = $importer->resolveDefaultSource();

        if ($source === null) {
            $this->markTestSkipped('ZIP de documentos MUNICPIOS/MUNICIPIOS no presente en la raíz.');
        }

        $parsed = $importer->parseSource($source);

        $this->assertSame([], $parsed['unmapped']);
        $this->assertCount(28, $parsed['affiliates']);
        $this->assertCount(299, $parsed['documents']);
    }

    public function test_duplicate_complete_expedientes_copies_fixed_docs_all_months_and_protects_shared_files(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $complete = Client::create([
            'user_id' => $user->id,
            'clave' => '0001',
            'tipo_persona' => 'fisica',
            'razon_social' => 'Afiliado Completo',
        ]);
        $incomplete = Client::create([
            'user_id' => $user->id,
            'clave' => '0002',
            'tipo_persona' => 'fisica',
            'razon_social' => 'Afiliado Incompleto',
        ]);

        foreach (MunicipiosDocumentsImporter::DOCUMENT_TITLES as $type => $title) {
            $path = "expedientes/clientes/{$complete->id}/2026/11/{$type}.pdf";
            Storage::disk('public')->put($path, 'contenido-demo');

            ClientDocument::create([
                'client_id' => $complete->id,
                'user_id' => $user->id,
                'document_type' => $type,
                'title' => $title,
                'file_path' => $path,
                'file_name' => "{$type}.pdf",
                'file_extension' => 'pdf',
                'file_size' => 14,
                'year' => 2026,
                'month' => 11,
            ]);
        }

        // Incompleto: solo 8 de 9 (falta ine)
        foreach (MunicipiosDocumentsImporter::DOCUMENT_TITLES as $type => $title) {
            if ($type === 'ine') {
                continue;
            }
            ClientDocument::create([
                'client_id' => $incomplete->id,
                'user_id' => $user->id,
                'document_type' => $type,
                'title' => $title,
                'file_path' => "expedientes/clientes/{$incomplete->id}/2026/11/{$type}.pdf",
                'file_name' => "{$type}.pdf",
                'file_extension' => 'pdf',
                'file_size' => 14,
                'year' => 2026,
                'month' => 11,
            ]);
        }

        $importer = new MunicipiosDocumentsImporter();
        $stats = $importer->duplicateCompleteExpedientesAcrossYear();

        // 6 documentos fijos x 11 meses faltantes = 66 registros nuevos en el afiliado completo
        $this->assertSame(1, $stats['clients_processed']);
        $this->assertSame(66, $stats['documents_created']);

        // Los 3 excluidos solo deben quedar en noviembre (1 registro cada uno)
        foreach (MunicipiosDocumentsImporter::EXCLUDED_ANNUAL_DUPLICATION_TYPES as $excluded) {
            $this->assertSame(
                1,
                ClientDocument::where('client_id', $complete->id)->where('document_type', $excluded)->count()
            );
        }

        // Los 6 fijos deben existir en los 12 meses de 2026
        $fixedTypes = array_diff(
            array_keys(MunicipiosDocumentsImporter::DOCUMENT_TITLES),
            MunicipiosDocumentsImporter::EXCLUDED_ANNUAL_DUPLICATION_TYPES
        );
        foreach ($fixedTypes as $fixed) {
            $this->assertSame(
                12,
                ClientDocument::where('client_id', $complete->id)->where('document_type', $fixed)->count()
            );
        }

        // El afiliado incompleto no debe haberse duplicado
        $this->assertSame(8, ClientDocument::where('client_id', $incomplete->id)->count());

        // Idempotente en segunda ejecución
        $second = $importer->duplicateCompleteExpedientesAcrossYear();
        $this->assertSame(0, $second['documents_created']);

        // Eliminar el INE de enero NO borra el archivo físico compartido por los otros 11 meses
        $janIne = ClientDocument::where('client_id', $complete->id)
            ->where('document_type', 'ine')
            ->where('month', 1)
            ->firstOrFail();

        $this->actingAs($user)
            ->delete(route('clients.documents.destroy', [$complete->id, $janIne->id]))
            ->assertRedirect();

        Storage::disk('public')->assertExists($janIne->file_path);
    }
}
