<?php

namespace App\Http\Controllers;

use App\Models\Tax;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class TaxController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Tax::class);
    }

    public function index()
    {
        $taxes = Tax::latest()->get();
        return Inertia::render('Taxes/Index', [
            'taxes' => $taxes
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'clave' => 'required|string|max:50',
            'tipo' => 'required|in:IVA,ISR,IEPS',
            'tasa' => 'required|numeric|min:0|max:100',
            'exento' => 'required|boolean',
        ]);

        Tax::create([
            'user_id' => Auth::id(),
            'nombre' => $validated['nombre'],
            'clave' => $validated['clave'],
            'tipo' => $validated['tipo'],
            'tasa' => $validated['exento'] ? 0 : $validated['tasa'],
            'exento' => $validated['exento'],
        ]);

        return redirect()->back()->with('success', 'Impuesto creado correctamente.');
    }

    public function update(Request $request, Tax $tax)
    {

        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'clave' => 'required|string|max:50',
            'tipo' => 'required|in:IVA,ISR,IEPS',
            'tasa' => 'required|numeric|min:0|max:100',
            'exento' => 'required|boolean',
        ]);

        $tax->update([
            'nombre' => $validated['nombre'],
            'clave' => $validated['clave'],
            'tipo' => $validated['tipo'],
            'tasa' => $validated['exento'] ? 0 : $validated['tasa'],
            'exento' => $validated['exento'],
        ]);

        return redirect()->back()->with('success', 'Impuesto actualizado.');
    }

    public function destroy(Tax $tax)
    {
        $tax->delete();
        return redirect()->back()->with('success', 'Impuesto eliminado.');
    }
}
