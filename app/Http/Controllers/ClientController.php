<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientDocument;
use App\Constants\SatBancos;
use App\Constants\SatRegimenes;
use App\Http\Requests\StoreClientRequest; // <--- Usamos el Request
use App\Http\Requests\UpdateClientRequest; // <--- (Asumiendo que creas uno similar al Store)
use App\Http\Requests\StoreCommentRequest; // <--- Usamos el Request
use App\Services\AiSummaryService;         // <--- Usamos el Servicio
use App\Services\MunicipiosDocumentsImporter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Jobs\GenerateClientAiSummary;

class ClientController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Client::class);
    }

    public function index(Request $request)
    {
        $sort = in_array($request->input('sort'), ['clave', 'razon_social'], true)
            ? (string) $request->input('sort')
            : 'clave';
        $direction = $request->input('direction') === 'desc' ? 'desc' : 'asc';

        $query = Client::query()
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('razon_social', 'like', "%{$search}%")
                        ->orWhere('rfc', 'like', "%{$search}%")
                        ->orWhere('clave', 'like', "%{$search}%")
                        ->orWhere('curp', 'like', "%{$search}%");
                });
            });

        if ($sort === 'razon_social') {
            $query->orderBy('razon_social', $direction)
                ->orderByRaw("CASE WHEN clave IS NULL OR clave = '' THEN 1 ELSE 0 END ASC")
                ->orderBy('clave', 'asc');
        } else {
            // Por defecto consecutivo 0001 en adelante; los registros sin clave van al final
            $query->orderByRaw("CASE WHEN clave IS NULL OR clave = '' THEN 1 ELSE 0 END ASC")
                ->orderByRaw("LENGTH(clave) {$direction}")
                ->orderBy('clave', $direction)
                ->orderBy('razon_social', 'asc');
        }

        $clients = $query->paginate(10)->withQueryString();

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => [
                'search' => $request->input('search', ''),
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    public function create() 
    { 
        return Inertia::render('Clients/Create', [
            'regimenes' => SatRegimenes::all(),
            'sat_bancos' => SatBancos::all(),
        ]); 
    }

    // Inyección de dependencia: StoreClientRequest ya viene validado
    public function store(StoreClientRequest $request)
    {
        $data = $request->validated();
        
        if (!empty($data['sat_regimen_fiscal'])) {
            $regimenObj = collect(SatRegimenes::all())->firstWhere('id', $data['sat_regimen_fiscal']);
            if ($regimenObj) {
                $data['regimen_fiscal'] = $regimenObj['id'] . ' - ' . $regimenObj['texto'];
            }
        }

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
            'documents' => fn($q) => $q->with('user')->orderBy('year', 'desc')->orderBy('month', 'desc')->latest()
        ]);
        
        return Inertia::render('Clients/Show', ['client' => $client]);
    }

    public function edit(Client $client) 
    { 
        return Inertia::render('Clients/Edit', [
            'client' => $client,
            'regimenes' => SatRegimenes::all(),
            'sat_bancos' => SatBancos::all(),
        ]); 
    }

    // Actualización de cliente usando UpdateClientRequest
    public function update(UpdateClientRequest $request, Client $client)
    {
        $data = $request->validated();

        if (!empty($data['sat_regimen_fiscal'])) {
            $regimenObj = collect(SatRegimenes::all())->firstWhere('id', $data['sat_regimen_fiscal']);
            if ($regimenObj) {
                $data['regimen_fiscal'] = $regimenObj['id'] . ' - ' . $regimenObj['texto'];
            }
        }

        if ($request->hasFile('constancia_file')) {
            // Eliminar anterior si existe
            if ($client->constancia_path) {
                Storage::disk('public')->delete($client->constancia_path);
            }
            $data['constancia_path'] = $request->file('constancia_file')->store('constancias', 'public');
        }
        
        $client->update($data);
        return redirect()->back()->with('success', 'Afiliado actualizado correctamente.');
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

    public function storeDocument(Request $request, Client $client)
    {
        $validated = $request->validate([
            'document_type' => 'required|string|max:60',
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png,webp|max:20480',
            'year' => 'nullable|integer|min:2000|max:2100',
            'month' => 'nullable|integer|min:1|max:12',
            'title' => 'nullable|string|max:255',
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $month = (int) ($validated['month'] ?? now()->month);
        $documentType = $validated['document_type'];
        $uploadedFile = $request->file('file');

        $monthFormatted = str_pad($month, 2, '0', STR_PAD_LEFT);
        $directory = "expedientes/clientes/{$client->id}/{$year}/{$monthFormatted}";
        $path = $uploadedFile->store($directory, 'public');

        $existing = $client->documents()
            ->where('document_type', $documentType)
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        if ($existing) {
            if ($existing->file_path && $existing->file_path !== $path) {
                $existing->deleteFileIfUnreferenced();
            }
            $existing->update([
                'user_id' => Auth::id(),
                'title' => $validated['title'] ?? $existing->title,
                'file_path' => $path,
                'file_name' => $uploadedFile->getClientOriginalName(),
                'file_extension' => strtolower($uploadedFile->getClientOriginalExtension()),
                'file_size' => $uploadedFile->getSize(),
            ]);
        } else {
            $client->documents()->create([
                'user_id' => Auth::id(),
                'document_type' => $documentType,
                'title' => $validated['title'] ?? null,
                'file_path' => $path,
                'file_name' => $uploadedFile->getClientOriginalName(),
                'file_extension' => strtolower($uploadedFile->getClientOriginalExtension()),
                'file_size' => $uploadedFile->getSize(),
                'year' => $year,
                'month' => $month,
            ]);
        }

        // Si el expediente quedó completo (9/9), duplicar documentos fijos a los 12 meses del año
        (new MunicipiosDocumentsImporter())->duplicateCompleteExpedientesAcrossYear($client->id, $year);

        return redirect()->back();
    }

    public function destroyDocument(Client $client, ClientDocument $document)
    {
        if ($document->client_id !== $client->id) {
            abort(404);
        }

        $document->deleteFileIfUnreferenced();

        $document->delete();

        return redirect()->back();
    }

    public function downloadDocumentsZip(Request $request, Client $client)
    {
        $validated = $request->validate([
            'year' => 'required|integer',
            'month' => 'required|integer|min:1|max:12',
            'ids' => 'nullable|string',
        ]);

        $year = (int) $validated['year'];
        $month = (int) $validated['month'];
        $ids = !empty($validated['ids']) ? array_filter(explode(',', $validated['ids'])) : [];

        $query = $client->documents()
            ->where('year', $year)
            ->where('month', $month);

        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }

        $documents = $query->get();

        if ($documents->isEmpty()) {
            return redirect()->back();
        }

        $rfc = preg_replace('/[^A-Za-z0-9]/', '', $client->rfc ?: 'AFILIADO');
        $monthStr = str_pad($month, 2, '0', STR_PAD_LEFT);
        $zipFileName = "{$rfc}_Expediente_{$year}_{$monthStr}.zip";
        $tempZipPath = tempnam(sys_get_temp_dir(), 'zip_');

        $zip = new \ZipArchive();
        if ($zip->open($tempZipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'No se pudo crear el archivo ZIP.');
        }

        $usedNames = [];
        foreach ($documents as $doc) {
            $filePath = Storage::disk('public')->path($doc->file_path);
            if (file_exists($filePath)) {
                $ext = pathinfo($filePath, PATHINFO_EXTENSION);
                $cleanTitle = preg_replace('/[^A-Za-z0-9_\-\s]/', '', $doc->title ?: $doc->document_type);
                $entryName = "{$cleanTitle}.{$ext}";

                $i = 1;
                while (in_array(strtolower($entryName), $usedNames)) {
                    $entryName = "{$cleanTitle}_{$i}.{$ext}";
                    $i++;
                }
                $usedNames[] = strtolower($entryName);

                $zip->addFile($filePath, $entryName);
            }
        }

        $zip->close();

        return response()->download($tempZipPath, $zipFileName)->deleteFileAfterSend(true);
    }

    // Helper privado para seguridad (DRY - Don't Repeat Yourself)
    private function authorizeUser(Client $client)
    { 
        if ($client->user_id !== Auth::id()) {
            abort(403, 'No tienes permiso para ver este cliente.');
        }
    }
}