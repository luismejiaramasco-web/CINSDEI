<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\IntranetAnnouncement;
use App\Models\IntranetDocument;
use App\Models\IntranetLink;
use App\Models\IntranetRequest;
use App\Models\User;
use App\Notifications\IntranetAlertNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntranetTest extends TestCase
{
    use RefreshDatabase;

    public function test_intranet_permissions_announcements_documents_links_and_requests(): void
    {
        Notification::fake();
        Storage::fake('public');

        $admin = User::factory()->create(['rol' => User::ROL_ADMIN, 'activo' => true]);
        $staff = User::factory()->create(['rol' => User::ROL_VENDEDOR, 'activo' => true]);
        $staff->updatePushSubscription('https://push.example/staff', 'p256dh-staff', 'auth-staff');
        $admin->updatePushSubscription('https://push.example/admin', 'p256dh-admin', 'auth-admin');

        Employee::create([
            'nombre' => 'Colaborador Sin Cuenta',
            'puesto' => 'Operaciones',
            'pin' => '9182',
            'hora_entrada' => '09:00',
            'tolerancia_minutos' => 10,
            'activo' => true,
        ]);

        // 1. Vendedor puede ver Intranet, publicar felicitaciones/social, pero NO publicar avisos oficiales ni enlaces
        $this->actingAs($staff)
            ->get(route('intranet.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Intranet/Index')
                ->where('canManage', false)
            );

        $this->actingAs($staff)
            ->post(route('intranet.announcements.store'), [
                'title' => 'Intento oficial no autorizado',
                'body' => 'Texto',
                'category' => 'urgente',
            ])
            ->assertSessionHasErrors('category');

        // Colaborador puede registrar su cumpleaños y felicitar a otro en el muro (notifica al festejado)
        $this->actingAs($staff)
            ->patch(route('intranet.birthday.update'), ['fecha_nacimiento' => '1995-12-30'])
            ->assertRedirect();
        $this->assertSame('1995-12-30', $staff->fresh()->fecha_nacimiento->format('Y-m-d'));

        $this->actingAs($staff)
            ->post(route('intranet.announcements.store'), [
                'category' => 'cumpleanos',
                'celebrated_user_id' => $admin->id,
                'body' => 'Muchas felicidades en tu cumpleaños!',
            ])
            ->assertRedirect();

        $birthdayPost = IntranetAnnouncement::where('category', 'cumpleanos')->firstOrFail();
        Notification::assertSentTo($admin, IntranetAlertNotification::class);

        // Reacciones (crear, cambiar y quitar) y comentarios
        $this->actingAs($admin)
            ->post(route('intranet.announcements.react', $birthdayPost), ['reaction' => 'celebrate'])
            ->assertRedirect();
        $this->assertDatabaseHas('intranet_post_reactions', [
            'announcement_id' => $birthdayPost->id,
            'user_id' => $admin->id,
            'reaction' => 'celebrate',
        ]);

        $this->actingAs($admin)
            ->post(route('intranet.comments.store', $birthdayPost), ['body' => 'Muchas gracias equipo!'])
            ->assertRedirect();
        $this->assertDatabaseHas('intranet_post_comments', [
            'announcement_id' => $birthdayPost->id,
            'user_id' => $admin->id,
            'body' => 'Muchas gracias equipo!',
        ]);

        // 2. Admin publica aviso urgente con push -> notifica a dispositivos vinculados
        $this->actingAs($admin)
            ->post(route('intranet.announcements.store'), [
                'title' => 'Cierre de mes viernes 3pm',
                'body' => 'Enviar expedientes completos.',
                'category' => 'urgente',
                'is_pinned' => true,
                'notify_push' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('intranet_announcements', [
            'title' => 'Cierre de mes viernes 3pm',
            'is_pinned' => true,
        ]);
        Notification::assertSentTo($staff, IntranetAlertNotification::class);

        // 3. Admin sube documento .docx y acceso rápido seguro (bloquea javascript:)
        $docx = UploadedFile::fake()->create('Formato_Carta.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->actingAs($admin)
            ->post(route('intranet.documents.store'), [
                'title' => 'Formato Carta Poder',
                'category' => 'formato',
                'file' => $docx,
            ])
            ->assertRedirect();

        $doc = IntranetDocument::firstOrFail();
        Storage::disk('public')->assertExists($doc->file_path);

        $this->actingAs($admin)
            ->post(route('intranet.links.store'), [
                'title' => 'XSS',
                'url' => 'javascript:alert(1)',
                'category' => 'otro',
            ])
            ->assertSessionHasErrors('url');

        $this->actingAs($admin)
            ->post(route('intranet.links.store'), [
                'title' => 'Portal SAT',
                'url' => 'https://www.sat.gob.mx',
                'category' => 'sat',
            ])
            ->assertRedirect();
        $this->assertSame(1, IntranetLink::count());

        // 4. Colaborador envía solicitud -> notifica a admin -> admin aprueba -> notifica a colaborador
        $this->actingAs($staff)
            ->post(route('intranet.requests.store'), [
                'type' => 'permiso',
                'subject' => 'Permiso médico jueves',
                'details' => 'Cita 11am',
                'date_from' => '2026-12-31',
                'date_to' => '2026-12-31',
            ])
            ->assertRedirect();

        $req = IntranetRequest::firstOrFail();
        $this->assertSame('pendiente', $req->status);
        Notification::assertSentTo($admin, IntranetAlertNotification::class);

        $this->actingAs($admin)
            ->patch(route('intranet.requests.review', $req), [
                'status' => 'aprobada',
                'admin_note' => 'Autorizado sin problema.',
            ])
            ->assertRedirect();

        $req->refresh();
        $this->assertSame('aprobada', $req->status);
        $this->assertSame($admin->id, $req->reviewed_by);
    }
}
