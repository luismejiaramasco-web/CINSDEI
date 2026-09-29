<?php

namespace App\Http\Controllers;

use App\Models\Serie;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class SerieController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Serie::class);
    }

    public function index()
    {
        $series = Serie::latest()->get();
        return Inertia::render('Series/Index', [
            'series' => $series
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'prefijo' => 'nullable|string|max:10',
            'ultimo_folio' => 'required|integer|min:0',
        ]);

        Serie::create([
            'user_id' => Auth::id(),
            'nombre' => $validated['nombre'],
            'prefijo' => $validated['prefijo'],
            'ultimo_folio' => $validated['ultimo_folio'],
        ]);

        return redirect()->back()->with('success', 'Serie creada exitosamente.');
    }

    public function update(Request $request, Serie $series)
    {

        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'prefijo' => 'nullable|string|max:10',
            'ultimo_folio' => 'required|integer|min:0',
        ]);

        $series->update($validated);

        return redirect()->back()->with('success', 'Serie actualizada.');
    }

    public function destroy(Serie $series)
    {
        $series->delete();
        return redirect()->back()->with('success', 'Serie eliminada.');
    }

}
