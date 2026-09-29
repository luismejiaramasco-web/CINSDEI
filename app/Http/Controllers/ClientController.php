<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Http\Requests\StoreClientRequest; // <--- Usamos el Request
use App\Http\Requests\UpdateClientRequest; // <--- (Asumiendo que creas uno similar al Store)
use App\Http\Requests\StoreCommentRequest; // <--- Usamos el Request
use App\Services\AiSummaryService;         // <--- Usamos el Servicio
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Services\SatCatalogService;
use App\Jobs\GenerateClientAiSummary;

class ClientController extends Controller
{
    protected $satService;

    public function __construct(SatCatalogService $satService)
    {
        $this->satService = $satService;
        $this->authorizeResource(Client::class);
    }

    public function index(Request $request)
    {
        // Scope local query clean up
        $clients = Client::query()
            ->when($request->search, function($q, $search) {
                $q->where(function($sub) use ($search) {
                    $sub->where('razon_social', 'like', "%{$search}%")
                        ->orWhere('rfc', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Clients/Index', [
            'clients' => $clients, 
            'filters' => $request->only(['search'])
        ]);
    }

    public function create() 
    { 
        return Inertia::render('Clients/Create', [
            'regimenes' => $this->satService->getRegimenes()
        ]); 
    }

    // Inyección de dependencia: StoreClientRequest ya viene validado
    public function store(StoreClientRequest $request)
    {
        $data = $request->validated();
        
        if ($request->hasFile('constancia_file')) {
            $data['constancia_path'] = $request->file('constancia_file')->store('constancias', 'public');
        }

        $request->user()->clients()->create($data);
        
        return redirect()->back();
    }

    public function show(Client $client, AiSummaryService $aiService)
    {

        // Generar resumen inicial en segundo plano si no tiene uno
        if (empty($client->ai_summary)) {
            GenerateClientAiSummary::dispatch($client);
        }

        $client->load([
            'comments' => fn($q) => $q->with('user')->latest(),
            'quotations' => fn($q) => $q->with('serie')->latest()
        ]);
        
        return Inertia::render('Clients/Show', ['client' => $client]);
    }

    public function edit(Client $client) 
    { 
        return Inertia::render('Clients/Edit', [
            'client' => $client,
            'regimenes' => $this->satService->getRegimenes()
        ]); 
    }

    // Actualización de cliente usando UpdateClientRequest
    public function update(UpdateClientRequest $request, Client $client)
    {
        
        $data = $request->validated();

        if ($request->hasFile('constancia_file')) {
            // Eliminar anterior si existe
            if ($client->constancia_path) {
                Storage::disk('public')->delete($client->constancia_path);
            }
            $data['constancia_path'] = $request->file('constancia_file')->store('constancias', 'public');
        }
        
        $client->update($data);
        return redirect()->route('dashboard');
    }

    public function destroy(Client $client) 
    {
        $client->delete();
        return redirect()->back();
    }

    // --- MÉTODOS ADICIONALES (Refactorizados) ---

    public function storeComment(StoreCommentRequest $request, Client $client)
    {

        $data = $request->validated();
        $path = null;

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('comments', 'public');
        }

        $client->comments()->create([
            'user_id' => Auth::id(),
            'content' => $data['content'] ?? '',
            'file_path' => $path
        ]);

        return redirect()->back();
    }

    // Inyectamos el servicio automáticamente
    public function generateSummary(Client $client)
    {
        GenerateClientAiSummary::dispatch($client);
        return redirect()->back();
    }

    // Helper privado para seguridad (DRY - Don't Repeat Yourself)
    private function authorizeUser(Client $client)
    { 
        if ($client->user_id !== Auth::id()) {
            abort(403, 'No tienes permiso para ver este cliente.');
        }
    }
}