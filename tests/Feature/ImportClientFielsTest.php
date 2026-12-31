<?php

namespace Tests\Feature;

use App\Console\Commands\ImportClientFiels;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ImportClientFielsTest extends TestCase
{
    use RefreshDatabase;

    public function test_extracts_passwords_from_plain_and_labeled_txt_files(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'fiel_txt_');
        file_put_contents($tmp, "CIEC: NoEsEsta\nCONTRASEÑA FIEL: Secreto2026!\n");

        $candidates = ImportClientFiels::extractPasswordCandidates([$tmp]);
        @unlink($tmp);

        $this->assertContains('Secreto2026!', $candidates);
        $this->assertContains('NoEsEsta', $candidates);
    }

    public function test_imports_verified_fiel_and_prefers_valid_password_over_broken_duplicate(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $client = Client::create([
            'user_id' => $user->id,
            'clave' => '0001',
            'rfc' => 'GUAA930725RU9',
            'razon_social' => 'ANDREA ANAHI GUERRERO ALVARADO',
        ]);

        $workDir = sys_get_temp_dir() . '/test_fiels_' . uniqid();
        $badDir = $workDir . '/0001 FIEL_GUAA930725RU9_BAD';
        $goodDir = $workDir . '/0001 FIEL_GUAA930725RU9_OK';
        mkdir($badDir, 0700, true);
        mkdir($goodDir, 0700, true);

        try {
            // Generar par RSA + certificado DER + llave PKCS8 DER encriptada real
            $privPem = $workDir . '/priv.pem';
            $cerPem = $workDir . '/cer.pem';
            $cerDer = $goodDir . '/test.cer';
            $keyDer = $goodDir . '/test.key';
            $pass = 'MiClaveFiel2026';

            $this->runCmd(['openssl', 'genrsa', '-out', $privPem, '2048']);
            $this->runCmd([
                'openssl', 'req', '-new', '-x509', '-key', $privPem, '-out', $cerPem, '-days', '365',
                '-subj', '/CN=TEST/x500UniqueIdentifier=GUAA930725RU9',
            ]);
            $this->runCmd(['openssl', 'x509', '-in', $cerPem, '-outform', 'DER', '-out', $cerDer]);
            $this->runCmd([
                'openssl', 'pkcs8', '-topk8', '-inform', 'PEM', '-outform', 'DER',
                '-in', $privPem, '-out', $keyDer, '-passout', 'pass:' . $pass,
            ]);
            file_put_contents($goodDir . '/clave.txt', "CLAVE FIEL: {$pass}\n");

            // Carpeta duplicada con contraseña incorrecta
            copy($cerDer, $badDir . '/test.cer');
            copy($keyDer, $badDir . '/test.key');
            file_put_contents($badDir . '/clave.txt', "PasswordIncorrecta\n");

            $this->artisan('sat:import-fiels', ['source' => $workDir])
                ->assertExitCode(0);

            $client->refresh();
            $this->assertNotNull($client->fiel_cer_path);
            $this->assertNotNull($client->fiel_key_path);
            $this->assertSame($pass, $client->fiel_password);
            $this->assertNotNull($client->fiel_valid_to);
            Storage::disk('local')->assertExists($client->fiel_cer_path);
            Storage::disk('local')->assertExists($client->fiel_key_path);
        } finally {
            $this->rrmdir($workDir);
        }
    }

    private function runCmd(array $cmd): void
    {
        $p = new Process($cmd);
        $p->mustRun();
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }
}
