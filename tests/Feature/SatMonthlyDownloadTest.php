<?php

namespace Tests\Feature;

use App\Console\Commands\DownloadSatMonthlyDocs;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\SatDownloadLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SatMonthlyDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function createClientWithFiel(User $owner, string $clave, string $rfc, ?string $validTo = '2029-12-31'): Client
    {
        $client = Client::create([
            'clave' => $clave,
            'rfc' => $rfc,
            'razon_social' => "Afiliado {$clave} SA",
            'regimen_fiscal' => '601',
            'cp' => '42000',
            'calle' => 'Juarez',
            'colonia' => 'Centro',
            'municipio' => 'Pachuca',
            'estado' => 'Hidalgo',
            'user_id' => $owner->id,
            'fiel_cer_path' => "sat-credentials/{$clave}/fiel.cer",
            'fiel_key_path' => "sat-credentials/{$clave}/fiel.key",
            'fiel_password' => 'secreto-fiel-test',
            'fiel_valid_to' => $validTo,
        ]);

        Storage::disk('local')->put($client->fiel_cer_path, 'FAKE-CER');
        Storage::disk('local')->put($client->fiel_key_path, 'FAKE-KEY');

        return $client;
    }

    public function test_dry_run_detects_valid_fiel_and_skips_expired(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->create(['rol' => User::ROL_ADMIN, 'activo' => true]);
        $valid = $this->createClientWithFiel($admin, '0001', 'XAXX010101001', '2030-01-01');
        $expired = $this->createClientWithFiel($admin, '0002', 'XAXX010101002', '2020-01-01');

        $this->artisan('sat:download-monthly --period=2027-01 --dry-run')
            ->expectsOutputToContain($valid->rfc)
            ->expectsOutputToContain('FIEL vencida')
            ->assertExitCode(0);
    }

    public function test_ingest_bot_result_registers_documents_history_and_errors(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->create(['rol' => User::ROL_ADMIN, 'activo' => true]);
        $client = $this->createClientWithFiel($admin, '0001', 'XAXX010101001');

        $csfRel = "expedientes/clientes/{$client->id}/2027/01/csf_2027_01.pdf";
        Storage::disk('public')->put($csfRel, '%PDF-1.4 fake csf bytes ' . str_repeat('A', 600));

        $summary = DownloadSatMonthlyDocs::ingestBotResult($client, '2027-01', [
            'ok' => false,
            'csf' => ['status' => 'ok', 'attempts' => 1, 'error' => null, 'screenshot' => null],
            'opinion' => [
                'status' => 'error',
                'attempts' => 3,
                'error' => 'Timeout esperando visor 32-D',
                'screenshot' => '/var/www/cinsdei/storage/logs/sat_bot/error_2027_01_01_XAXX010101001_opinion_try3.png',
            ],
        ]);

        $this->assertSame(['ok' => 1, 'error' => 1], $summary);

        $this->assertDatabaseHas('client_documents', [
            'client_id' => $client->id,
            'document_type' => 'constancia_fiscal',
            'file_name' => 'csf_2027_01.pdf',
            'year' => 2027,
            'month' => 1,
        ]);

        $this->assertSame($csfRel, $client->fresh()->constancia_path);

        $this->assertDatabaseHas('sat_download_logs', [
            'client_id' => $client->id,
            'period' => '2027-01',
            'doc_type' => 'csf',
            'status' => 'ok',
            'file_path' => $csfRel,
        ]);

        $this->assertDatabaseHas('sat_download_logs', [
            'client_id' => $client->id,
            'period' => '2027-01',
            'doc_type' => 'opinion',
            'status' => 'error',
            'attempts' => 3,
        ]);

        // En una segunda ejecución sin --force, solo debe intentar 'opinion' (ya no 'csf')
        $this->artisan('sat:download-monthly --period=2027-01 --dry-run')
            ->expectsOutputToContain('-> opinion')
            ->assertExitCode(0);
    }
}
