<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChecadorTest extends TestCase
{
    use RefreshDatabase;

    private function kioskToken(): string
    {
        return substr(hash_hmac('sha256', 'cinsdei-kiosk-token', (string) config('app.key')), 0, 20);
    }

    public function test_authenticated_user_can_manage_employees_and_guest_is_redirected(): void
    {
        $user = User::factory()->create(['rol' => User::ROL_VENDEDOR]);

        $this->get(route('asistencias.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($user)
            ->post(route('asistencias.employees.store'), [
                'nombre' => 'Maria Lopez',
                'puesto' => 'Recepción',
                'pin' => '4821',
                'hora_entrada' => '09:00',
                'tolerancia_minutos' => 10,
                'activo' => true,
            ])
            ->assertRedirect();

        $emp = Employee::where('pin', '4821')->firstOrFail();
        $this->assertSame('Maria Lopez', $emp->nombre);

        $this->actingAs($user)
            ->get(route('asistencias.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checador/Index')
                ->has('employees', 1)
            );
    }

    public function test_kiosk_requires_token_and_records_four_step_attendance_with_photo_and_retardo(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::parse('2026-12-15 09:25:00', 'America/Mexico_City'));

        $emp = Employee::create([
            'nombre' => 'Carlos Perez',
            'puesto' => 'Operaciones',
            'pin' => '1234',
            'hora_entrada' => '09:00',
            'tolerancia_minutos' => 10,
            'activo' => true,
        ]);

        // Sin token ni sesión admin debe rechazar acceso a tablet
        $this->get(route('checador.kiosk'))->assertForbidden();

        $token = $this->kioskToken();

        // Con token autorizado abre modo kiosco y permite cámara solo para el mismo origen
        $this->get(route('checador.kiosk', ['k' => $token]))
            ->assertOk()
            ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()')
            ->assertInertia(fn ($page) => $page->component('Checador/Kiosk'));

        // Lookup PIN inicial sugiere 'entrada'
        $this->postJson(route('checador.lookup'), ['pin' => '1234', 'kiosk_token' => $token])
            ->assertOk()
            ->assertJsonPath('employee.nombre', 'Carlos Perez')
            ->assertJsonPath('siguiente_tipo', 'entrada');

        // Registrar entrada a las 09:25 (25 min tarde vs 09:00 + 10 min tolerancia -> retardo = true)
        $foto = UploadedFile::fake()->image('selfie.jpg', 640, 480);
        $this->postJson(route('checador.checkin'), [
            'pin' => '1234',
            'tipo' => 'entrada',
            'kiosk_token' => $token,
            'foto' => $foto,
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('attendance.es_retardo', true)
            ->assertJsonPath('attendance.minutos_retardo', 25);

        $att = Attendance::firstOrFail();
        Storage::disk('public')->assertExists($att->foto_path);

        // Bloquea doble toque accidental dentro de 60 segundos
        $this->postJson(route('checador.checkin'), [
            'pin' => '1234',
            'tipo' => 'entrada',
            'kiosk_token' => $token,
            'foto' => UploadedFile::fake()->image('selfie2.jpg', 640, 480),
        ])->assertStatus(422);

        // Siguiente lookup sugiere 'comida_inicio'
        $this->postJson(route('checador.lookup'), ['pin' => '1234', 'kiosk_token' => $token])
            ->assertOk()
            ->assertJsonPath('siguiente_tipo', 'comida_inicio');

        // Avanzar a salida de comida, regreso y salida final
        Carbon::setTestNow(Carbon::parse('2026-12-15 14:00:00', 'America/Mexico_City'));
        $this->postJson(route('checador.checkin'), [
            'pin' => '1234',
            'tipo' => 'comida_inicio',
            'kiosk_token' => $token,
            'foto' => UploadedFile::fake()->image('ci.jpg', 640, 480),
        ])->assertCreated();

        $this->postJson(route('checador.lookup'), ['pin' => '1234', 'kiosk_token' => $token])
            ->assertOk()
            ->assertJsonPath('siguiente_tipo', 'comida_fin');

        Carbon::setTestNow(Carbon::parse('2026-12-15 15:00:00', 'America/Mexico_City'));
        $this->postJson(route('checador.checkin'), [
            'pin' => '1234',
            'tipo' => 'comida_fin',
            'kiosk_token' => $token,
            'foto' => UploadedFile::fake()->image('cf.jpg', 640, 480),
        ])->assertCreated();

        $this->postJson(route('checador.lookup'), ['pin' => '1234', 'kiosk_token' => $token])
            ->assertOk()
            ->assertJsonPath('siguiente_tipo', 'salida');

        Carbon::setTestNow(Carbon::parse('2026-12-15 18:25:00', 'America/Mexico_City'));
        $this->postJson(route('checador.checkin'), [
            'pin' => '1234',
            'tipo' => 'salida',
            'kiosk_token' => $token,
            'foto' => UploadedFile::fake()->image('sal.jpg', 640, 480),
        ])->assertCreated();

        // Admin ve resumen con 8h 00m netas (9h totales - 1h comida) y puede exportar CSV
        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $this->actingAs($admin)
            ->get(route('asistencias.index', ['fecha_inicio' => '2026-12-15', 'fecha_fin' => '2026-12-15']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('resumenDiario.0.horas_netas', '8h 00m')
                ->where('resumenDiario.0.es_retardo', true)
                ->has('attendances', 4)
            );

        $this->actingAs($admin)
            ->get(route('asistencias.export', ['fecha_inicio' => '2026-12-15', 'fecha_fin' => '2026-12-15']))
            ->assertOk();

        Carbon::setTestNow();
    }

    public function test_kiosk_post_endpoints_require_explicit_token_and_work_without_user_session(): void
    {
        Employee::create([
            'nombre' => 'Ana Ruiz',
            'puesto' => 'Caja',
            'pin' => '5678',
            'activo' => true,
        ]);

        $token = $this->kioskToken();
        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);

        // Incluso con sesión autenticada o cookie, sin token explícito debe rechazar (protección al estar exento de CSRF)
        $this->actingAs($admin)
            ->withCookie('cinsdei_kiosk_token', $token)
            ->postJson(route('checador.lookup'), ['pin' => '5678'])
            ->assertForbidden();

        // Con X-Kiosk-Token funciona sin sesión de usuario activa
        auth()->logout();
        $this->withHeader('X-Kiosk-Token', $token)
            ->postJson(route('checador.lookup'), ['pin' => '5678'])
            ->assertOk()
            ->assertJsonPath('employee.nombre', 'Ana Ruiz');
    }
}
