<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Services\SatCatalogService;

class CompanyController extends Controller
{
    protected $satService;

    public function __construct(SatCatalogService $satService)
    {
        $this->satService = $satService;
    }

    public function edit()
    {
        $company = Company::where('user_id', Auth::id())->first();
        return Inertia::render('Company/Edit', [
            'company' => $company,
            'regimenes' => $this->satService->getRegimenes()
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
            'sat_regimen_fiscal' => 'nullable|string|max:5',
            'csd_cer' => 'nullable|file|max:2048',
            'csd_key' => 'nullable|file|max:2048',
            'csd_password' => 'nullable|string|max:255',
        ]);

        $updateData = [
            'nombre' => $validated['nombre'],
            'rfc' => $validated['rfc'],
            'direccion' => $validated['direccion'],
            'codigo_postal' => $validated['codigo_postal'] ?? null,
            'telefono' => $validated['telefono'],
            'email' => $validated['email'],
            'sat_regimen_fiscal' => $validated['sat_regimen_fiscal'],
        ];

        if (!empty($validated['csd_password'])) {
            $updateData['csd_password'] = $validated['csd_password'];
        }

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

        // Subida segura de CSD (.cer y .key) en almacenamiento privado local
        if ($request->hasFile('csd_cer')) {
            if ($company->csd_cer_path && Storage::disk('local')->exists($company->csd_cer_path)) {
                Storage::disk('local')->delete($company->csd_cer_path);
            }
            $cerPath = $request->file('csd_cer')->store('csd', 'local');
            $company->update(['csd_cer_path' => $cerPath]);
        }

        if ($request->hasFile('csd_key')) {
            if ($company->csd_key_path && Storage::disk('local')->exists($company->csd_key_path)) {
                Storage::disk('local')->delete($company->csd_key_path);
            }
            $keyPath = $request->file('csd_key')->store('csd', 'local');
            $company->update(['csd_key_path' => $keyPath]);
        }

        return redirect()->back()->with('success', 'Datos de empresa y certificados actualizados.');
    }
}
