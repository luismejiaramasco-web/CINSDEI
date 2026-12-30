<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage; // <--- IMPORTANTE: Necesario para manejar archivos
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        
        // Obtenemos los datos validados del Request
        $data = $request->validated();

        // === 1. LÓGICA DE LA FOTO ===
        if ($request->hasFile('foto')) {
            // Si el usuario ya tiene una foto, la borramos para no acumular basura
            if ($user->foto_path) {
                Storage::disk('public')->delete($user->foto_path);
            }

            // Guardamos la nueva imagen en la carpeta 'perfiles' dentro del disco 'public'
            $path = $request->file('foto')->store('perfiles', 'public');
            
            // Asignamos la ruta a la columna de la base de datos
            $user->foto_path = $path;
        }

        // === 2. ACTUALIZAR DATOS BÁSICOS ===
        unset($data['foto']);
        $user->fill($data);

        // Actualizamos el apodo manualmente si viene en la petición
        if ($request->has('apodo')) {
            $user->apodo = $request->input('apodo');
        }

        // Lógica SMTP (Cifrado de contraseña)
        if ($request->has('smtp_settings')) {
            $smtpSettings = $request->input('smtp_settings');
            
            // Si el usuario proporcionó una nueva contraseña, la encriptamos
            if (!empty($smtpSettings['password'])) {
                $smtpSettings['password'] = encrypt($smtpSettings['password']);
            } else {
                // Si la envió vacía, intentamos mantener la contraseña anterior
                if (isset($user->smtp_settings['password'])) {
                    $smtpSettings['password'] = $user->smtp_settings['password'];
                } else {
                    $smtpSettings['password'] = null;
                }
            }
            
            $user->smtp_settings = $smtpSettings;
        }

        if ($request->has('mail_template')) {
            $user->mail_template = $request->input('mail_template');
        }
        
        if ($request->has('mail_subject')) {
            $user->mail_subject = $request->input('mail_subject');
        }

        // Si cambió el correo, invalidamos la verificación
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Perfil actualizado correctamente.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        // Opcional: Borrar la foto si se elimina la cuenta
        if ($user->foto_path) {
            Storage::disk('public')->delete($user->foto_path);
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}