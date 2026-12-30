<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;

class UserController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(User::class);
    }

    public function index()
    {
        $totalPermissions = count(User::allPermissionKeys());

        $users = User::withCount('pushSubscriptions')->latest()->get()->map(function (User $u) use ($totalPermissions) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'apodo' => $u->apodo,
                'email' => $u->email,
                'rol' => $u->rol,
                'activo' => $u->isActive(),
                'notify_payment_reminders' => (bool) $u->notify_payment_reminders,
                'push_subscriptions_count' => (int) ($u->push_subscriptions_count ?? 0),
                'foto_path' => $u->foto_path,
                'created_at' => $u->created_at,
                'permissions_count' => count($u->resolvedPermissions()),
                'total_permissions' => $totalPermissions,
                'custom_permissions' => !$u->isAdmin() && is_array($u->permissions),
            ];
        });

        return Inertia::render('Users/Index', [
            'users' => $users,
            'totalPermissions' => $totalPermissions,
            'canManageAdmins' => Auth::user()->isAdmin(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Users/Create', [
            'permissionModules' => User::PERMISSION_MODULES,
            'roleDefaults' => User::roleDefaultsMap(),
            'canAssignAdmin' => Auth::user()->isAdmin(),
        ]);
    }

    public function store(Request $request)
    {
        $allowedRoles = [User::ROL_VENDEDOR, User::ROL_ATENCION];
        if (Auth::user()->isAdmin()) {
            $allowedRoles[] = User::ROL_ADMIN;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:' . User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'rol' => ['required', Rule::in($allowedRoles)],
            'apodo' => 'nullable|string|max:100',
            'fecha_nacimiento' => 'nullable|date|before:today',
            'activo' => 'nullable|boolean',
            'notify_payment_reminders' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(User::allPermissionKeys())],
        ]);

        $permissions = $validated['rol'] === User::ROL_ADMIN
            ? null
            : ($request->has('permissions')
                ? array_values(array_unique($validated['permissions'] ?? []))
                : null);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'rol' => $validated['rol'],
            'apodo' => $validated['apodo'] ?? null,
            'fecha_nacimiento' => $validated['fecha_nacimiento'] ?: null,
            'activo' => $request->boolean('activo', true),
            'notify_payment_reminders' => $request->boolean('notify_payment_reminders', false),
            'permissions' => $permissions,
        ]);

        return redirect()->route('users.index')->with('success', 'Usuario creado exitosamente.');
    }

    public function edit(User $user)
    {
        if ($user->isAdmin() && !Auth::user()->isAdmin()) {
            abort(403, 'Solo un administrador puede modificar a otro administrador.');
        }

        return Inertia::render('Users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'rol' => $user->rol,
                'apodo' => $user->apodo,
                'fecha_nacimiento' => $user->fecha_nacimiento?->format('Y-m-d') ?? '',
                'activo' => $user->isActive(),
                'notify_payment_reminders' => (bool) $user->notify_payment_reminders,
            ],
            'userPermissions' => $user->resolvedPermissions(),
            'permissionModules' => User::PERMISSION_MODULES,
            'roleDefaults' => User::roleDefaultsMap(),
            'canAssignAdmin' => Auth::user()->isAdmin(),
            'isProtectedUser' => $user->id === 1 || $user->id === Auth::id(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        if ($user->isAdmin() && !Auth::user()->isAdmin()) {
            abort(403, 'Solo un administrador puede modificar a otro administrador.');
        }

        $allowedRoles = [User::ROL_VENDEDOR, User::ROL_ATENCION];
        if (Auth::user()->isAdmin()) {
            $allowedRoles[] = User::ROL_ADMIN;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email,' . $user->id,
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'rol' => ['required', Rule::in($allowedRoles)],
            'apodo' => 'nullable|string|max:100',
            'fecha_nacimiento' => 'nullable|date|before:today',
            'activo' => 'nullable|boolean',
            'notify_payment_reminders' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(User::allPermissionKeys())],
        ]);

        // Proteger al administrador principal (#1) y a la propia sesión contra bloqueo accidental
        $rol = $user->id === 1 ? User::ROL_ADMIN : $validated['rol'];
        $activo = ($user->id === 1 || $user->id === Auth::id())
            ? true
            : $request->boolean('activo', $user->isActive());

        $permissions = $rol === User::ROL_ADMIN
            ? null
            : ($request->has('permissions')
                ? array_values(array_unique($validated['permissions'] ?? []))
                : $user->permissions);

        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'rol' => $rol,
            'apodo' => $validated['apodo'] ?? null,
            'fecha_nacimiento' => $validated['fecha_nacimiento'] ?: null,
            'activo' => $activo,
            'notify_payment_reminders' => $request->boolean('notify_payment_reminders', false),
            'permissions' => $permissions,
        ];

        if ($request->filled('password')) {
            $userData['password'] = Hash::make($validated['password']);
        }

        $user->update($userData);

        return redirect()->route('users.index')->with('success', 'Usuario y permisos actualizados correctamente.');
    }

    public function toggleActive(User $user)
    {
        $this->authorize('update', $user);

        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        if ($user->id === 1) {
            return redirect()->back()->with('error', 'No se puede desactivar al administrador principal.');
        }

        if ($user->isAdmin() && !Auth::user()->isAdmin()) {
            abort(403, 'Solo un administrador puede suspender a otro administrador.');
        }

        $nextState = !$user->isActive();
        $user->update(['activo' => $nextState]);

        return redirect()->back()->with(
            'success',
            $nextState ? "Usuario {$user->name} reactivado." : "Usuario {$user->name} desactivado."
        );
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        if ($user->id === 1) {
            return redirect()->back()->with('error', 'No se puede eliminar al administrador principal.');
        }

        if ($user->isAdmin() && !Auth::user()->isAdmin()) {
            abort(403, 'Solo un administrador puede eliminar a otro administrador.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Usuario eliminado correctamente.');
    }
}
