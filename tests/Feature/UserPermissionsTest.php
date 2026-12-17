<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_users_toggle_active_and_assign_granular_permissions(): void
    {
        $admin = User::factory()->create(['rol' => User::ROL_ADMIN, 'activo' => true]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Operador Bancos',
                'email' => 'bancos@cinsdei.com',
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
                'rol' => User::ROL_VENDEDOR,
                'apodo' => 'bancos',
                'activo' => true,
                'permissions' => ['clients.view', 'concentrados.bancos'],
            ])
            ->assertRedirect(route('users.index'));

        $created = User::where('email', 'bancos@cinsdei.com')->firstOrFail();
        $this->assertTrue($created->isActive());
        $this->assertSame(['clients.view', 'concentrados.bancos'], $created->resolvedPermissions());

        // Editar permisos
        $this->actingAs($admin)
            ->put(route('users.update', $created), [
                'name' => 'Operador Bancos Editado',
                'email' => 'bancos@cinsdei.com',
                'rol' => User::ROL_VENDEDOR,
                'activo' => true,
                'permissions' => ['clients.view'],
            ])
            ->assertRedirect(route('users.index'));

        $created->refresh();
        $this->assertSame('Operador Bancos Editado', $created->name);
        $this->assertSame(['clients.view'], $created->resolvedPermissions());

        // Suspender usuario
        $this->actingAs($admin)
            ->patch(route('users.toggle-active', $created))
            ->assertRedirect();

        $this->assertFalse($created->fresh()->isActive());

        // Eliminar usuario
        $this->actingAs($admin)
            ->delete(route('users.destroy', $created))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_inactive_user_cannot_login_and_active_session_is_revoked(): void
    {
        $inactive = User::factory()->create([
            'rol' => User::ROL_VENDEDOR,
            'activo' => false,
            'password' => bcrypt('Secret123!'),
        ]);

        // Bloquea login
        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'Secret123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        // Si ya tenía sesión, el middleware EnsureUserIsActive la cierra
        $this->actingAs($inactive)
            ->get(route('clients.index'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_granular_permissions_are_enforced_across_modules_and_actions(): void
    {
        $owner = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $client = Client::create([
            'user_id' => $owner->id,
            'razon_social' => 'AFILIADO PRUEBA',
            'rfc' => 'XAXX010101000',
            'tipo_persona' => 'fisica',
            'fiel_password' => 'ClaveSuperSecreta',
        ]);

        // Usuario solo con clients.view y concentrados.bancos (sin dashboard, sin borrar, sin SAT, sin saldos)
        $restricted = User::factory()->create([
            'rol' => User::ROL_VENDEDOR,
            'activo' => true,
            'permissions' => ['clients.view', 'concentrados.bancos'],
        ]);

        // Dashboard redirige al primer módulo permitido en lugar de 403
        $this->actingAs($restricted)
            ->get(route('dashboard'))
            ->assertRedirect(route('clients.index'));

        // Permitidos
        $this->actingAs($restricted)->get(route('clients.index'))->assertOk();
        $this->actingAs($restricted)->get(route('concentrados.bancos'))->assertOk();

        // Ficha de afiliado NO debe exponer credenciales SAT si no tiene clients.sat_credentials
        $this->actingAs($restricted)
            ->get(route('clients.show', $client))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('sat_credentials', null));

        // Restringidos devuelven 403
        $this->actingAs($restricted)->get(route('concentrados.saldos'))->assertForbidden();
        $this->actingAs($restricted)->get(route('clients.create'))->assertForbidden();
        $this->actingAs($restricted)->delete(route('clients.destroy', $client))->assertForbidden();
        $this->actingAs($restricted)->post(route('clients.sat-credentials.store', [$client, 'fiel']), ['password' => 'x'])->assertForbidden();
        $this->actingAs($restricted)->get(route('asistencias.index'))->assertForbidden();
        $this->actingAs($restricted)->get(route('users.index'))->assertForbidden();
    }

    public function test_non_admin_with_users_manage_cannot_escalate_to_or_modify_admin(): void
    {
        $admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $manager = User::factory()->create([
            'rol' => User::ROL_VENDEDOR,
            'permissions' => ['users.manage'],
        ]);

        // No puede editar a un administrador
        $this->actingAs($manager)
            ->get(route('users.edit', $admin))
            ->assertForbidden();

        // No puede crear un administrador
        $this->actingAs($manager)
            ->post(route('users.store'), [
                'name' => 'Intento Admin',
                'email' => 'intento@cinsdei.com',
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
                'rol' => User::ROL_ADMIN,
            ])
            ->assertSessionHasErrors('rol');
    }
}
