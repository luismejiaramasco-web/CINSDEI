<?php

namespace Tests\Feature;

use App\Models\AutomotiveCredit;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutomotiveCreditsTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_seeds_three_automotive_credits_and_report_renders(): void
    {
        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);

        $this->assertSame(3, AutomotiveCredit::count());
        $this->assertDatabaseHas('automotive_credits', [
            'secuencia' => '0007',
            'vehiculo_serie' => 'LVVAGFCD4TD016688',
        ]);
        $this->assertDatabaseHas('automotive_credits', [
            'secuencia' => '0019',
            'vehiculo_serie' => 'LSCBBZ2A6SG803022',
        ]);
        $this->assertDatabaseHas('automotive_credits', [
            'secuencia' => '0021',
            'vehiculo_serie' => 'LSCBBZ2A4SG802645',
        ]);

        $this->actingAs($admin)
            ->get(route('concentrados.creditos-automotrices'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Concentrados/CreditosAutomotrices')
                ->has('credits', 3)
                ->where('summary.total_creditos', 3)
            );
    }

    public function test_automotive_credits_attach_to_client_show_and_appear_in_agenda_with_exact_amounts(): void
    {
        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);

        $elizabeth = Client::create([
            'user_id' => $admin->id,
            'clave' => '0007',
            'razon_social' => 'Elizabeth Osorio Mariano',
            'rfc' => 'OOME950302HEA',
            'tipo_persona' => 'fisica',
        ]);

        $credit = AutomotiveCredit::where('secuencia', '0007')->firstOrFail();
        $credit->update(['client_id' => $elizabeth->id]);

        // Ficha del afiliado incluye el crédito automotriz anexado
        $this->actingAs($admin)
            ->get(route('clients.show', $elizabeth))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Clients/Show')
                ->has('client.automotive_credits', 1)
                ->where('client.automotive_credits.0.vehiculo_serie', 'LVVAGFCD4TD016688')
            );

        // Agenda diciembre 2026: Pago Irregular $1,927.34 el 15/12/2026
        $decEvents = $this->actingAs($admin)
            ->getJson(route('agenda.events', ['start' => '2026-12-01', 'end' => '2026-12-31']))
            ->assertOk()
            ->json();

        $initEvent = collect($decEvents)->firstWhere('id', "auto_init_{$credit->id}_2026-12-15");
        $this->assertNotNull($initEvent);
        $this->assertSame('credito_automotriz', $initEvent['type']);
        $this->assertSame(1927.34, (float) $initEvent['credit_details']['importe']);

        // Agenda enero 2027: 3 pagos mensuales (#1) con sus montos exactos
        $jan2027 = collect($this->actingAs($admin)
            ->getJson(route('agenda.events', ['start' => '2027-01-01', 'end' => '2027-01-31']))
            ->assertOk()
            ->json())
            ->where('type', 'credito_automotriz')
            ->values();

        $this->assertCount(3, $jan2027);
        $amounts2027 = $jan2027->pluck('credit_details.importe')->map(fn ($v) => (float) $v)->sort()->values()->all();
        $this->assertSame([8395.0, 12678.0, 15649.0], $amounts2027);

        // Agenda diciembre 2032: pago #72 con montos finales
        $dec2032 = collect($this->actingAs($admin)
            ->getJson(route('agenda.events', ['start' => '2032-12-01', 'end' => '2032-12-31']))
            ->assertOk()
            ->json())
            ->where('type', 'credito_automotriz')
            ->values();

        $this->assertCount(3, $dec2032);
        $amounts2032 = $dec2032->pluck('credit_details.importe')->map(fn ($v) => (float) $v)->sort()->values()->all();
        $this->assertSame([10000.0, 13937.47, 17470.65], $amounts2032);
    }

    public function test_automotive_credits_respect_permissions_and_crud(): void
    {
        $restricted = User::factory()->create([
            'rol' => User::ROL_VENDEDOR,
            'permissions' => ['concentrados.creditos_automotrices'],
        ]);

        // Puede ver, no puede crear
        $this->actingAs($restricted)->get(route('concentrados.creditos-automotrices'))->assertOk();
        $this->actingAs($restricted)->post(route('concentrados.creditos-automotrices.store'), [])->assertForbidden();

        // Admin puede crear y eliminar
        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $this->actingAs($admin)->post(route('concentrados.creditos-automotrices.store'), [
            'secuencia' => '0099',
            'afiliado_nombre' => 'Afiliado Demo',
            'vehiculo_marca' => 'Nissan',
            'vehiculo_linea' => 'Versa Advance',
            'vehiculo_modelo' => '2026',
            'acreedor' => 'NR Finance',
            'monto_credito' => 300000,
            'monto_total_pagar' => 420000,
            'plazo_meses' => 60,
            'dia_pago' => 10,
            'primer_pago_fecha' => '2027-01-10',
            'pagos_detalle' => [
                ['etiqueta' => 'Pago 1 al 60', 'importe' => 7000, 'desde_pago' => 1, 'hasta_pago' => 60],
            ],
            'instituciones_pago' => ['BBVA Ref. 12345'],
            'activo' => true,
        ])->assertRedirect();

        $created = AutomotiveCredit::where('secuencia', '0099')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('concentrados.creditos-automotrices.destroy', $created))
            ->assertRedirect();

        $this->assertDatabaseMissing('automotive_credits', ['id' => $created->id]);
    }
}
