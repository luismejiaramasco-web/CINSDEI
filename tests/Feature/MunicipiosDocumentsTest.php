<?php

namespace Tests\Feature;

use App\Services\MunicipiosDocumentsImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
