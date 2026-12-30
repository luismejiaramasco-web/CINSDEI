<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\IntranetAnnouncement;
use App\Models\IntranetDocument;
use App\Models\IntranetLink;
use App\Models\IntranetPostComment;
use App\Models\IntranetPostReaction;
use App\Models\IntranetRequest;
use App\Models\User;
use App\Notifications\IntranetAlertNotification;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class IntranetController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $user->hasPermission('intranet.manage');

        $announcementsQuery = IntranetAnnouncement::with([
            'user:id,name,rol,foto_path',
            'celebratedUser:id,name,foto_path',
            'reactions:id,announcement_id,user_id,reaction',
            'comments.user:id,name,foto_path',
        ])
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at');

        if (!$canManage) {
            $announcementsQuery->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()->toDateString());
            });
        }

        $documents = IntranetDocument::with('user:id,name')
            ->orderByDesc('created_at')
            ->get();

        $links = IntranetLink::orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $requestsQuery = IntranetRequest::with(['user:id,name,email,foto_path', 'reviewer:id,name'])
            ->orderByRaw("CASE WHEN status = 'pendiente' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        if (!$canManage) {
            $requestsQuery->where('user_id', $user->id);
        }

        // Directorio unificado reutilizando usuarios del sistema + empleados del checador
        $users = User::where('activo', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'rol', 'apodo', 'fecha_nacimiento', 'foto_path']);

        $employees = Employee::where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'puesto', 'hora_entrada']);

        $empByNorm = [];
        foreach ($employees as $emp) {
            $empByNorm[$this->normalizeName($emp->nombre)] = $emp;
        }

        $directory = [];
        $matchedEmpIds = [];

        foreach ($users as $u) {
            $norm = $this->normalizeName($u->name);
            $matchedEmp = $empByNorm[$norm] ?? null;
            if ($matchedEmp) {
                $matchedEmpIds[$matchedEmp->id] = true;
            }
            $directory[] = [
                'key' => 'u_' . $u->id,
                'user_id' => $u->id,
                'name' => $u->name,
                'apodo' => $u->apodo,
                'email' => $u->email,
                'rol' => $u->rol,
                'puesto' => $matchedEmp?->puesto,
                'hora_entrada' => $matchedEmp?->hora_entrada ? substr((string) $matchedEmp->hora_entrada, 0, 5) : null,
                'fecha_nacimiento' => $u->fecha_nacimiento?->format('Y-m-d'),
                'foto_path' => $u->foto_path,
                'has_account' => true,
            ];
        }

        foreach ($employees as $emp) {
            if (isset($matchedEmpIds[$emp->id])) {
                continue;
            }
            $directory[] = [
                'key' => 'e_' . $emp->id,
                'user_id' => null,
                'name' => $emp->nombre,
                'apodo' => null,
                'email' => null,
                'rol' => null,
                'puesto' => $emp->puesto,
                'hora_entrada' => $emp->hora_entrada ? substr((string) $emp->hora_entrada, 0, 5) : null,
                'fecha_nacimiento' => null,
                'foto_path' => null,
                'has_account' => false,
            ];
        }

        // Cumpleaños de hoy y próximos 30 días
        $today = Carbon::now('America/Mexico_City')->startOfDay();
        $todayBirthdays = [];
        $upcomingBirthdays = [];

        foreach ($users as $u) {
            if (!$u->fecha_nacimiento) {
                continue;
            }
            $bMonth = (int) $u->fecha_nacimiento->month;
            $bDay = (int) $u->fecha_nacimiento->day;

            $next = Carbon::create($today->year, $bMonth, min($bDay, Carbon::create($today->year, $bMonth, 1)->daysInMonth), 0, 0, 0, $today->timezone);
            if ($next->lt($today)) {
                $ny = $today->year + 1;
                $next = Carbon::create($ny, $bMonth, min($bDay, Carbon::create($ny, $bMonth, 1)->daysInMonth), 0, 0, 0, $today->timezone);
            }
            $daysUntil = (int) $today->diffInDays($next, false);

            $entry = [
                'id' => $u->id,
                'name' => $u->name,
                'apodo' => $u->apodo,
                'foto_path' => $u->foto_path,
                'puesto' => $empByNorm[$this->normalizeName($u->name)]?->puesto,
                'day' => $bDay,
                'month' => $bMonth,
                'next_date' => $next->toDateString(),
                'days_until' => $daysUntil,
            ];

            if ($daysUntil === 0) {
                $todayBirthdays[] = $entry;
            } elseif ($daysUntil > 0 && $daysUntil <= 30) {
                $upcomingBirthdays[] = $entry;
            }
        }

        usort($upcomingBirthdays, fn ($a, $b) => $a['days_until'] <=> $b['days_until']);

        return Inertia::render('Intranet/Index', [
            'announcements' => $announcementsQuery->limit(60)->get(),
            'documents' => $documents,
            'links' => $links,
            'requests' => $requestsQuery->limit(100)->get(),
            'directory' => $directory,
            'teamUsers' => $users->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'foto_path' => $u->foto_path,
                'rol' => $u->rol,
            ])->values(),
            'todayBirthdays' => $todayBirthdays,
            'upcomingBirthdays' => $upcomingBirthdays,
            'canManage' => $canManage,
        ]);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $user = $request->user();
        $canManage = $user->hasPermission('intranet.manage');

        $allowedCategories = $canManage
            ? 'general,cumpleanos,reconocimiento,aviso,urgente,politica,evento'
            : 'general,cumpleanos,reconocimiento';

        $validated = $request->validate([
            'title' => 'nullable|string|max:180',
            'body' => 'required|string|max:5000',
            'category' => "required|in:{$allowedCategories}",
            'celebrated_user_id' => 'nullable|exists:users,id',
            'image' => 'nullable|image|max:10240',
            'is_pinned' => 'boolean',
            'notify_push' => 'boolean',
            'expires_at' => 'nullable|date',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('intranet/posts', 'public');
        }

        $celebratedId = !empty($validated['celebrated_user_id']) ? (int) $validated['celebrated_user_id'] : null;
        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            if ($validated['category'] === 'cumpleanos' && $celebratedId) {
                $celebratedName = User::where('id', $celebratedId)->value('name');
                $title = $celebratedName ? "Feliz cumpleaños, {$celebratedName}" : 'Felicitación de cumpleaños';
            } elseif ($validated['category'] === 'reconocimiento' && $celebratedId) {
                $celebratedName = User::where('id', $celebratedId)->value('name');
                $title = $celebratedName ? "Reconocimiento para {$celebratedName}" : 'Reconocimiento al equipo';
            } else {
                $title = Str::limit(preg_replace('/\s+/', ' ', $validated['body']) ?? $validated['body'], 72);
            }
        }

        $announcement = IntranetAnnouncement::create([
            'user_id' => $user->id,
            'celebrated_user_id' => $celebratedId,
            'title' => $title,
            'body' => $validated['body'],
            'image_path' => $imagePath,
            'category' => $validated['category'],
            'is_pinned' => $canManage && (bool) ($validated['is_pinned'] ?? false),
            'notify_push' => $canManage && (bool) ($validated['notify_push'] ?? false),
            'expires_at' => $canManage ? ($validated['expires_at'] ?: null) : null,
        ]);

        // Notificación push masiva (solo si un gestor activó notify_push)
        if ($announcement->notify_push) {
            $prefix = $announcement->category === 'urgente' ? 'CINSDEI App · Aviso urgente' : 'CINSDEI App · Nuevo en Intranet';
            $snippet = Str::limit(preg_replace('/\s+/', ' ', $announcement->body) ?? $announcement->body, 140);
            $recipients = User::where('activo', true)->whereHas('pushSubscriptions')->get();
            foreach ($recipients as $recipient) {
                try {
                    $recipient->notify(new IntranetAlertNotification(
                        title: $prefix,
                        body: "{$announcement->title}\n{$snippet}",
                        tab: 'avisos',
                        tag: 'cinsdei-aviso-' . $announcement->id,
                    ));
                } catch (\Throwable $e) {
                    Log::warning('Error enviando push de publicación en Intranet', ['user_id' => $recipient->id, 'error' => $e->getMessage()]);
                }
            }
        } elseif ($celebratedId && $celebratedId !== $user->id) {
            // Si felicitaron o reconocieron a alguien, avisarle en CINSDEI App
            $target = User::where('id', $celebratedId)->where('activo', true)->whereHas('pushSubscriptions')->first();
            if ($target) {
                try {
                    $pushTitle = $announcement->category === 'cumpleanos'
                        ? 'CINSDEI App · Te felicitaron en Intranet'
                        : 'CINSDEI App · Nuevo reconocimiento';
                    $target->notify(new IntranetAlertNotification(
                        title: $pushTitle,
                        body: "{$user->name}: " . Str::limit(preg_replace('/\s+/', ' ', $announcement->body) ?? $announcement->body, 130),
                        tab: 'avisos',
                        tag: 'cinsdei-felicitacion-' . $announcement->id,
                    ));
                } catch (\Throwable $e) {
                    Log::warning('Error enviando push de felicitación', ['user_id' => $target->id, 'error' => $e->getMessage()]);
                }
            }
        }

        return redirect()->back()->with('success', 'Publicación compartida en el muro.');
    }

    public function togglePinAnnouncement(IntranetAnnouncement $announcement): RedirectResponse
    {
        $announcement->update(['is_pinned' => !$announcement->is_pinned]);
        return redirect()->back()->with('success', $announcement->is_pinned ? 'Publicación fijada arriba.' : 'Publicación desfijada.');
    }

    public function destroyAnnouncement(Request $request, IntranetAnnouncement $announcement): RedirectResponse
    {
        $user = $request->user();
        if ($announcement->user_id !== $user->id && !$user->hasPermission('intranet.manage')) {
            abort(403, 'No tienes permiso para eliminar esta publicación.');
        }

        if ($announcement->image_path) {
            Storage::disk('public')->delete($announcement->image_path);
        }
        $announcement->delete();
        return redirect()->back()->with('success', 'Publicación eliminada.');
    }

    public function toggleReaction(Request $request, IntranetAnnouncement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'reaction' => 'required|in:like,celebrate,love,clap',
        ]);

        $userId = $request->user()->id;
        $existing = IntranetPostReaction::where('announcement_id', $announcement->id)
            ->where('user_id', $userId)
            ->first();

        if ($existing && $existing->reaction === $validated['reaction']) {
            $existing->delete();
        } elseif ($existing) {
            $existing->update(['reaction' => $validated['reaction']]);
        } else {
            IntranetPostReaction::create([
                'announcement_id' => $announcement->id,
                'user_id' => $userId,
                'reaction' => $validated['reaction'],
            ]);
        }

        return redirect()->back();
    }

    public function storeComment(Request $request, IntranetAnnouncement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'body' => 'required|string|max:1200',
        ]);

        IntranetPostComment::create([
            'announcement_id' => $announcement->id,
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        return redirect()->back();
    }

    public function destroyComment(Request $request, IntranetPostComment $comment): RedirectResponse
    {
        $user = $request->user();
        if ($comment->user_id !== $user->id && !$user->hasPermission('intranet.manage')) {
            abort(403, 'No tienes permiso para eliminar este comentario.');
        }

        $comment->delete();
        return redirect()->back();
    }

    public function updateMyBirthday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'fecha_nacimiento' => 'required|date|before:today',
        ]);

        $request->user()->update(['fecha_nacimiento' => $validated['fecha_nacimiento']]);
        return redirect()->back()->with('success', 'Tu fecha de cumpleaños quedó registrada en la Intranet.');
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'category' => 'required|in:manual,formato,politica,contrato,otro',
            'description' => 'nullable|string|max:500',
            'file' => 'required|file|max:51200|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,odt,rtf,png,jpg,jpeg,webp',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $origName = $file->getClientOriginalName();
        $safeBase = Str::slug(pathinfo($origName, PATHINFO_FILENAME)) ?: 'documento';
        $storedName = $safeBase . '_' . time() . '_' . Str::random(4) . '.' . $ext;
        $path = $file->storeAs('intranet/docs', $storedName, 'public');

        IntranetDocument::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'file_path' => $path,
            'file_name' => $origName,
            'file_extension' => $ext,
            'file_size' => (int) $file->getSize(),
        ]);

        return redirect()->back()->with('success', 'Documento agregado a la biblioteca interna.');
    }

    public function destroyDocument(IntranetDocument $document): RedirectResponse
    {
        if ($document->file_path) {
            Storage::disk('public')->delete($document->file_path);
        }
        $document->delete();
        return redirect()->back()->with('success', 'Documento eliminado de la Intranet.');
    }

    public function storeLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:120',
            'url' => ['required', 'url', 'max:500', 'regex:/^https?:\/\//i'],
            'category' => 'required|in:sat,bancos,operacion,soporte,otro',
            'description' => 'nullable|string|max:255',
        ]);

        IntranetLink::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'url' => $validated['url'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Acceso rápido guardado.');
    }

    public function destroyLink(IntranetLink $link): RedirectResponse
    {
        $link->delete();
        return redirect()->back()->with('success', 'Acceso rápido eliminado.');
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:vacaciones,permiso,papeleria,soporte,otro',
            'subject' => 'required|string|max:180',
            'details' => 'nullable|string|max:2000',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $req = IntranetRequest::create([
            'user_id' => $request->user()->id,
            'type' => $validated['type'],
            'subject' => $validated['subject'],
            'details' => $validated['details'] ?? null,
            'date_from' => $validated['date_from'] ?: null,
            'date_to' => $validated['date_to'] ?: null,
            'status' => 'pendiente',
        ]);

        $managers = User::where('activo', true)
            ->where('id', '!=', $request->user()->id)
            ->whereHas('pushSubscriptions')
            ->get()
            ->filter(fn (User $u) => $u->hasPermission('intranet.manage'));

        foreach ($managers as $manager) {
            try {
                $manager->notify(new IntranetAlertNotification(
                    title: 'CINSDEI App · Nueva solicitud interna',
                    body: "{$request->user()->name} · " . ucfirst($req->type) . "\n{$req->subject}",
                    tab: 'solicitudes',
                    tag: 'cinsdei-solicitud-' . $req->id,
                ));
            } catch (\Throwable $e) {
                Log::warning('Error enviando push de nueva solicitud Intranet', ['user_id' => $manager->id, 'error' => $e->getMessage()]);
            }
        }

        return redirect()->back()->with('success', 'Solicitud enviada correctamente.');
    }

    public function reviewRequest(Request $request, IntranetRequest $intranetRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:aprobada,rechazada',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $intranetRequest->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $requester = $intranetRequest->user;
        if ($requester && $requester->activo && $requester->pushSubscriptions()->exists()) {
            try {
                $label = $validated['status'] === 'aprobada' ? 'aprobada' : 'rechazada';
                $note = !empty($validated['admin_note']) ? "\nNota: {$validated['admin_note']}" : '';
                $requester->notify(new IntranetAlertNotification(
                    title: "CINSDEI App · Solicitud {$label}",
                    body: "{$intranetRequest->subject}{$note}",
                    tab: 'solicitudes',
                    tag: 'cinsdei-solicitud-res-' . $intranetRequest->id,
                ));
            } catch (\Throwable $e) {
                Log::warning('Error enviando push de respuesta de solicitud', ['user_id' => $requester->id, 'error' => $e->getMessage()]);
            }
        }

        return redirect()->back()->with('success', 'Solicitud actualizada.');
    }

    public function destroyRequest(Request $request, IntranetRequest $intranetRequest): RedirectResponse
    {
        $user = $request->user();
        $isOwnerPending = $intranetRequest->user_id === $user->id && $intranetRequest->status === 'pendiente';
        if (!$isOwnerPending && !$user->hasPermission('intranet.manage')) {
            abort(403, 'No tienes permiso para eliminar esta solicitud.');
        }

        $intranetRequest->delete();
        return redirect()->back()->with('success', 'Solicitud eliminada.');
    }

    private function normalizeName(?string $name): string
    {
        return Str::of((string) $name)->ascii()->lower()->replaceMatches('/\s+/', ' ')->trim()->toString();
    }
}
