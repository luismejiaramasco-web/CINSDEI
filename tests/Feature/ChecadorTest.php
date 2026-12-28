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

    public function test_weekly_report_calculates_gross_lunch_and_net_hours_for_all_employees_and_exports_csv(): void
    {
        $empA = Employee::create([
            'nombre' => 'Ana Ruiz',
            'puesto' => 'Caja',
            'pin' => '1111',
            'hora_entrada' => '09:00',
            'tolerancia_minutos' => 10,
            'activo' => true,
        ]);
        Employee::create([
            'nombre' => 'Beto Diaz',
            'puesto' => 'Soporte',
            'pin' => '2222',
            'hora_entrada' => '09:00',
            'tolerancia_minutos' => 10,
            'activo' => true,
        ]);

        // Lunes 2026-12-21: 09:00 a 18:30 con comida 14:00-15:00 => 9h 30m brutas - 1h comida = 8h 30m netas
        Attendance::create(['employee_id' => $empA->id, 'tipo' => Attendance::TIPO_ENTRADA, 'checked_at' => '2026-12-21 09:00:00']);
        Attendance::create(['employee_id' => $empA->id, 'tipo' => Attendance::TIPO_COMIDA_INICIO, 'checked_at' => '2026-12-21 14:00:00']);
        Attendance::create(['employee_id' => $empA->id, 'tipo' => Attendance::TIPO_COMIDA_FIN, 'checked_at' => '2026-12-21 15:00:00']);
        Attendance::create(['employee_id' => $empA->id, 'tipo' => Attendance::TIPO_SALIDA, 'checked_at' => '2026-12-21 18:30:00']);

        // Martes 2026-12-22: 09:00 a 17:00 sin comida => 8h 00m netas
        Attendance::create(['employee_id' => $empA->id, 'tipo' => Attendance::TIPO_ENTRADA, 'checked_at' => '2026-12-22 09:00:00']);
        Attendance::create(['employee_id' => $empA->id, 'tipo' => Attendance::TIPO_SALIDA, 'checked_at' => '2026-12-22 17:00:00']);

        // Miércoles 2026-12-23: solo entrada (jornada incompleta, no suma horas pero cuenta día e incompleta)
        Attendance::create(['employee_id' => $empA->id, 'tipo' => Attendance::TIPO_ENTRADA, 'checked_at' => '2026-12-23 09:00:00']);

        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);

        $this->actingAs($admin)
            ->get(route('asistencias.index', ['semana' => '2026-12-23']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('reporteSemanal.semana_inicio', '2026-12-21')
                ->where('reporteSemanal.semana_fin', '2026-12-27')
                ->has('reporteSemanal.empleados', 2)
                ->where('reporteSemanal.empleados.0.empleado', 'Ana Ruiz')
                ->where('reporteSemanal.empleados.0.horas_brutas', '17h 30m')
                ->where('reporteSemanal.empleados.0.horas_comida', '1h 00m')
                ->where('reporteSemanal.empleados.0.horas_netas', '16h 30m')
                ->where('reporteSemanal.empleados.0.horas_decimal', 16.5)
                ->where('reporteSemanal.empleados.0.dias_trabajados', 3)
                ->where('reporteSemanal.empleados.0.dias_incompletos', 1)
                ->where('reporteSemanal.empleados.1.empleado', 'Beto Diaz')
                ->where('reporteSemanal.empleados.1.horas_netas', '0h 00m')
                ->where('reporteSemanal.empleados.1.dias_trabajados', 0)
            );

        $this->actingAs($admin)
            ->get(route('asistencias.export', ['tipo' => 'semanal', 'semana' => '2026-12-23']))
            ->assertOk();
    }

    public function test_admin_can_add_missing_manual_attendance_and_updates_weekly_hours(): void
    {
        $emp = Employee::create([
            'nombre' => 'Luis Gomez',
            'puesto' => 'Operaciones',
            'pin' => '3333',
            'hora_entrada' => '09:00',
            'tolerancia_minutos' => 10,
            'activo' => true,
        ]);

        // Solo tiene entrada el miércoles 2026-12-23 (sin salida)
        Attendance::create([
            'employee_id' => $emp->id,
            'tipo' => Attendance::TIPO_ENTRADA,
            'checked_at' => '2026-12-23 09:00:00',
        ]);

        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);

        // Agregar manualmente salida a comida, regreso y salida final
        $this->actingAs($admin)->post(route('asistencias.store'), [
            'employee_id' => $emp->id,
            'tipo' => Attendance::TIPO_COMIDA_INICIO,
            'fecha' => '2026-12-23',
            'hora' => '14:00',
            'notas' => 'Olvidó checar comida',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('asistencias.store'), [
            'employee_id' => $emp->id,
            'tipo' => Attendance::TIPO_COMIDA_FIN,
            'fecha' => '2026-12-23',
            'hora' => '15:00',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('asistencias.store'), [
            'employee_id' => $emp->id,
            'tipo' => Attendance::TIPO_SALIDA,
            'fecha' => '2026-12-23',
            'hora' => '18:00',
            'notas' => 'Olvidó checar salida',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $emp->id,
            'tipo' => Attendance::TIPO_SALIDA,
            'notas' => 'Manual: Olvidó checar salida',
        ]);

        $this->actingAs($admin)
            ->get(route('asistencias.index', ['semana' => '2026-12-23']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('reporteSemanal.empleados.0.horas_brutas', '9h 00m')
                ->where('reporteSemanal.empleados.0.horas_comida', '1h 00m')
                ->where('reporteSemanal.empleados.0.horas_netas', '8h 00m')
                ->where('reporteSemanal.empleados.0.dias_incompletos', 0)
            );
    }

    public function test_period_reports_compute_nomina_retardos_incidencias_and_export_all_csv_types(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 18:00:00', 'America/Mexico_City'));

        $emp = Employee::create([
            'nombre' => 'Sofia Perez',
            'puesto' => 'Contabilidad',
            'pin' => '4444',
            'hora_entrada' => '09:00',
            'tolerancia_minutos' => 10,
            'activo' => true,
        ]);

        // Lunes 2026-12-21: retardo +20m, salida 19:20 con 1h 15m comida => 10h brutas - 1h15m = 8h 45m netas (0h 45m extra + 15m exceso comida)
        Attendance::create(['employee_id' => $emp->id, 'tipo' => Attendance::TIPO_ENTRADA, 'checked_at' => '2026-12-21 09:20:00', 'es_retardo' => true, 'minutos_retardo' => 20]);
        Attendance::create(['employee_id' => $emp->id, 'tipo' => Attendance::TIPO_COMIDA_INICIO, 'checked_at' => '2026-12-21 14:00:00']);
        Attendance::create(['employee_id' => $emp->id, 'tipo' => Attendance::TIPO_COMIDA_FIN, 'checked_at' => '2026-12-21 15:15:00']);
        Attendance::create(['employee_id' => $emp->id, 'tipo' => Attendance::TIPO_SALIDA, 'checked_at' => '2026-12-21 19:20:00']);

        // Martes 2026-12-22: falta (sin checada)
        // Miércoles 2026-12-23: solo entrada (incompleta / en_turno hoy)
        Attendance::create(['employee_id' => $emp->id, 'tipo' => Attendance::TIPO_ENTRADA, 'checked_at' => '2026-12-23 09:00:00']);

        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);

        $this->actingAs($admin)
            ->get(route('asistencias.index', ['fecha_inicio' => '2026-12-21', 'fecha_fin' => '2026-12-23']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('hoyEnVivo.conteos.en_turno', 1)
                ->where('reportesPeriodo.dias_habiles', 3)
                ->where('reportesPeriodo.nomina.0.dias_trabajados', 2)
                ->where('reportesPeriodo.nomina.0.faltas', 1)
                ->where('reportesPeriodo.nomina.0.retardos', 1)
                ->where('reportesPeriodo.nomina.0.incompletas', 1)
                ->where('reportesPeriodo.nomina.0.horas_regulares', '8h 00m')
                ->where('reportesPeriodo.nomina.0.horas_extra', '0h 45m')
                ->where('reportesPeriodo.nomina.0.horas_netas', '8h 45m')
                ->where('reportesPeriodo.nomina.0.comidas_excedidas', 1)
                ->has('reportesPeriodo.retardos', 1)
                ->has('reportesPeriodo.incidencias', 2)
                ->has('reportesPeriodo.extras', 1)
            );

        foreach (['nomina', 'extras', 'retardos', 'incidencias', 'resumen_diario'] as $tipo) {
            $this->actingAs($admin)
                ->get(route('asistencias.export', ['tipo' => $tipo, 'fecha_inicio' => '2026-12-21', 'fecha_fin' => '2026-12-23']))
                ->assertOk();
        }

        Carbon::setTestNow();
    }
}
