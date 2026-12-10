<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CompanyController extends Controller
{
    public function edit()
    {
        $company = Company::where('user_id', Auth::id())->first();
        return Inertia::render('Company/Edit', [
            'company' => $company,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'rfc' => 'nullable|string|max:20',
            'direccion' => 'nullable|string',
            'codigo_postal' => 'nullable|string|max:10',
            'telefono' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'logo' => 'nullable|image|max:2048',
        ]);

        $updateData = [
            'nombre' => $validated['nombre'],
            'rfc' => $validated['rfc'],
            'direccion' => $validated['direccion'],
            'codigo_postal' => $validated['codigo_postal'] ?? null,
            'telefono' => $validated['telefono'],
            'email' => $validated['email'],
        ];

        $company = Company::updateOrCreate(
            ['user_id' => Auth::id()],
            $updateData
        );

        if ($request->hasFile('logo')) {
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }
            $path = $request->file('logo')->store('logos', 'public');
            $company->update(['logo_path' => $path]);
        }

        return redirect()->back()->with('success', 'Datos de empresa actualizados.');
    }
}
