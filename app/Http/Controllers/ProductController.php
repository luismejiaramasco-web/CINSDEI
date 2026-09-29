<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Tax;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Product::class);
    }

    public function index()
    {
        $products = Product::select('id', 'codigo', 'nombre', 'precio_unitario', 'tipo', 'sat_clave_prod_serv', 'sat_clave_unidad')
            ->latest()
            ->paginate(15);

        return Inertia::render('Products/Index', [
            'products' => $products
        ]);
    }

    public function create()
    {
        $taxes = Tax::all();
        return Inertia::render('Products/Create', [
            'taxes' => $taxes
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'codigo' => 'nullable|string|max:100',
            'nombre' => 'required|string|max:255',
            'modelo' => 'nullable|string|max:100',
            'marca' => 'nullable|string|max:100',
            'descripcion' => 'nullable|string',
            'precio_unitario' => 'required|numeric|min:0',
            'tipo' => 'required|in:producto,servicio,software',
            'sat_clave_prod_serv' => 'nullable|string',
            'sat_clave_unidad' => 'nullable|string',
            'tax_id' => 'nullable|exists:taxes,id',
            'comentarios' => 'nullable|string',
        ]);

        $validated['user_id'] = Auth::id();
        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'Producto agregado al catálogo.');
    }

    public function edit(Product $product)
    {
        $taxes = Tax::all();
        return Inertia::render('Products/Edit', [
            'product' => $product,
            'taxes' => $taxes
        ]);
    }

    public function update(Request $request, Product $product)
    {

        $validated = $request->validate([
            'codigo' => 'nullable|string|max:100',
            'nombre' => 'required|string|max:255',
            'modelo' => 'nullable|string|max:100',
            'marca' => 'nullable|string|max:100',
            'descripcion' => 'nullable|string',
            'precio_unitario' => 'required|numeric|min:0',
            'tipo' => 'required|in:producto,servicio,software',
            'sat_clave_prod_serv' => 'nullable|string',
            'sat_clave_unidad' => 'nullable|string',
            'tax_id' => 'nullable|exists:taxes,id',
            'comentarios' => 'nullable|string',
        ]);

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Producto actualizado.');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->back()->with('success', 'Producto eliminado.');
    }

}
