<?php

namespace Tests\Feature;

use App\Console\Commands\CheckPaymentReminders;
use App\Models\AutomotiveCredit;
use App\Models\Client;
use App\Models\User;
use App\Notifications\PaymentDueReminder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentDueRemindersTest extends TestCase
{
    use RefreshDatabase;

    private function createClientWithBancos(User $owner, array $bancos, string $rfc = 'XAXX010101000'): Client
    {
        return Client::create([
            'clave' => '0001',
            'rfc' => $rfc,
            'razon_social' => 'Afiliado Prueba SA',
            'regimen_fiscal' => '601',
            'cp' => '42000',
            'calle' => 'Juarez',
            'colonia' => 'Centro',
            'municipio' => 'Pachuca',
            'estado' => 'Hidalgo',
            'user_id' => $owner->id,
            'bancos' => $bancos,
        ]);
    }

    public function test_collect_upcoming_payments_handles_cross_year_window_and_auto_credits(): void
    {
        AutomotiveCredit::query()->delete();
        Client::query()->delete();

        $owner = User::factory()->create(['rol' => User::ROL_ADMIN, 'activo' => true]);

        $this->createClientWithBancos($owner, [
            ['banco' => 'BBVA', 'producto' => 'Tarjeta de Credito', 'fecha_pago' => 29, 'adeudo_pago' => '5200'],
            ['banco' => 'NU', 'producto' => 'Tarjeta de Credito', 'fecha_pago' => 1, 'adeudo_pago' => '1800'],
            ['banco' => 'STORI', 'producto' => 'Tarjeta de Credito', 'fecha_pago' => 3, 'adeudo_pago' => '1100'],
            ['banco' => 'HSBC', 'producto' => 'Tarjeta de Credito', 'fecha_pago' => 5, 'adeudo_pago' => '900'],
            ['banco' => 'CITI', 'producto' => 'Tarjeta de Credito', 'fecha_pago' => 15, 'adeudo_pago' => '700'],
        ]);

        AutomotiveCredit::create([
            'afiliado_nombre' => 'Cliente Auto Activo',
            'acreedor' => 'BBVA Auto',
            'vehiculo_marca' => 'Kia',
            'vehiculo_linea' => 'K3',
            'vehiculo_modelo' => '2026',
            'plazo_meses' => 36,
            'dia_pago' => 1,
            'primer_pago_fecha' => '2027-01-01',
            'pagos_detalle' => [['desde_pago' => 1, 'hasta_pago' => 36, 'importe' => 8500]],
            'activo' => true,
        ]);

        AutomotiveCredit::create([
            'afiliado_nombre' => 'Cliente Auto Inactivo',
            'acreedor' => 'Santander',
            'plazo_meses' => 36,
            'dia_pago' => 29,
            'primer_pago_fecha' => '2026-12-29',
            'activo' => false,
        ]);

        $today = Carbon::create(2026, 12, 29, 0, 0, 0, 'America/Mexico_City');
        // Hitos exactos: 7 días antes (2027-01-05), 3 días antes (2027-01-01) y hoy (2026-12-29)
        $milestones = CheckPaymentReminders::collectUpcomingPayments($today, 7, [7, 3, 0]);

        $this->assertCount(4, $milestones);
        $this->assertSame([0, 3, 3, 7], array_column($milestones, 'days_left'));
        $this->assertSame('credito_automotriz', $milestones[1]['type']);

        // Día +5 (STORI día 3) NO entra en [7, 3, 0] pero sí en ventana continua 0..7
        $allWindow = CheckPaymentReminders::collectUpcomingPayments($today, 7);
        $this->assertCount(5, $allWindow);

        $todayOnly = CheckPaymentReminders::collectUpcomingPayments($today, 0, [0]);
        $this->assertCount(1, $todayOnly);
        $this->assertSame(0, $todayOnly[0]['days_left']);
    }

    public function test_command_notifies_only_opted_in_active_users_with_push_subscription(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 29, 9, 0, 0, 'America/Mexico_City'));

        AutomotiveCredit::query()->delete();
        Client::query()->delete();

        $optedInUser = User::factory()->create([
            'rol' => User::ROL_VENDEDOR,
            'activo' => true,
            'notify_payment_reminders' => true,
        ]);
        $optedInUser->updatePushSubscription('https://push.example/u1', 'p256dh-key-1', 'auth-1');

        $adminOptedOut = User::factory()->create([
            'rol' => User::ROL_ADMIN,
            'activo' => true,
            'notify_payment_reminders' => false,
        ]);
        $adminOptedOut->updatePushSubscription('https://push.example/u2', 'p256dh-key-2', 'auth-2');

        $inactiveUser = User::factory()->create([
            'rol' => User::ROL_VENDEDOR,
            'activo' => false,
            'notify_payment_reminders' => true,
        ]);
        $inactiveUser->updatePushSubscription('https://push.example/u3', 'p256dh-key-3', 'auth-3');

        $noDeviceUser = User::factory()->create([
            'rol' => User::ROL_VENDEDOR,
            'activo' => true,
            'notify_payment_reminders' => true,
        ]);

        // Dos pagos exactos: hoy (día 29) y en 3 días (día 1) -> deben salir 2 notificaciones individuales
        $this->createClientWithBancos($adminOptedOut, [
            ['banco' => 'BBVA', 'producto' => 'Tarjeta de Credito', 'fecha_pago' => 29, 'adeudo_pago' => '4100'],
            ['banco' => 'STORI', 'producto' => 'Tarjeta de Credito', 'fecha_pago' => 1, 'adeudo_pago' => '2500'],
        ]);

        // Dry-run no debe enviar nada
        $this->artisan('payments:check-reminders --milestones=7,3,0 --dry-run')
            ->assertExitCode(0);
        Notification::assertNothingSent();

        // Ejecución real: 1 notificación individual por pago solo al usuario activo con opt-in y dispositivo suscrito
        $this->artisan('payments:check-reminders --milestones=7,3,0')
            ->assertExitCode(0);

        Notification::assertSentToTimes($optedInUser, PaymentDueReminder::class, 2);
        Notification::assertSentTo($optedInUser, PaymentDueReminder::class, function (PaymentDueReminder $notification) {
            return str_contains($notification->buildTitle(), 'CINSDEI App')
                && !str_contains($notification->buildTitle(), 'PWA');
        });
        Notification::assertNotSentTo($adminOptedOut, PaymentDueReminder::class);
        Notification::assertNotSentTo($inactiveUser, PaymentDueReminder::class);
        Notification::assertNotSentTo($noDeviceUser, PaymentDueReminder::class);

        Carbon::setTestNow();
    }

    public function test_user_can_trigger_test_push_only_when_subscribed(): void
    {
        Notification::fake();

        $user = User::factory()->create(['rol' => User::ROL_ADMIN, 'activo' => true]);

        $this->actingAs($user)
            ->postJson(route('push.test'))
            ->assertStatus(422);

        $user->updatePushSubscription('https://push.example/test', 'p256dh-test', 'auth-test');

        $this->actingAs($user)
            ->postJson(route('push.test'))
            ->assertOk()
            ->assertJsonPath('success', true);

        Notification::assertSentTo($user, PaymentDueReminder::class);
    }

    public function test_root_service_worker_route_is_registered(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('pwa.sw'));
        $this->assertSame('/sw.js', parse_url(route('pwa.sw'), PHP_URL_PATH));
    }
}
