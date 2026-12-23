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
        $tipo = in_array($request->input('tipo'), ['fisica', 'moral'], true)
            ? (string) $request->input('tipo')
            : '';

        $curYear = (int) now()->year;
        $curMonth = (int) now()->month;

        $query = Client::query()
            ->withCount([
                'documents as docs_mes_count' => fn ($q) => $q->where('year', $curYear)->where('month', $curMonth),
            ])
            ->when($tipo !== '', fn ($q) => $q->where('tipo_persona', $tipo))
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

        $clients = $query->paginate(12)->withQueryString();

        $allStats = Client::query()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN tipo_persona = 'fisica' THEN 1 ELSE 0 END) as fisicas, SUM(CASE WHEN tipo_persona = 'moral' THEN 1 ELSE 0 END) as morales")
            ->first();

        $completosMes = ClientDocument::query()
            ->where('year', $curYear)
            ->where('month', $curMonth)
            ->select('client_id')
            ->groupBy('client_id')
            ->havingRaw('COUNT(DISTINCT document_type) >= 9')
            ->get()
            ->count();

        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => [
                'search' => $request->input('search', ''),
                'sort' => $sort,
                'direction' => $direction,
                'tipo' => $tipo,
            ],
            'stats' => [
                'total' => (int) ($allStats->total ?? 0),
                'fisicas' => (int) ($allStats->fisicas ?? 0),
                'morales' => (int) ($allStats->morales ?? 0),
                'expedientes_completos' => $completosMes,
                'periodo_label' => ($meses[$curMonth] ?? '') . ' ' . $curYear,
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

        $client = $request->user()->clients()->create($this->stripContractUploads($data));

        if (!empty($data['bancos']) && is_array($data['bancos'])) {
            $updatedBancos = $this->persistBankContractFiles($request, $data['bancos'], $client->id);
            if ($updatedBancos !== $client->bancos) {
                $client->update(['bancos' => $updatedBancos]);
            }
        }
        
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
            'documents' => fn($q) => $q->with('user')->orderBy('year', 'desc')->orderBy('month', 'desc')->latest(),
            'automotiveCredits',
            'activityLogs' => fn($q) => $q->with('user:id,name,foto_path')->limit(150),
        ]);
        
        return Inertia::render('Clients/Show', [
            'client' => $client,
            'sat_credentials' => Auth::user()->hasPermission('clients.sat_credentials')
                ? $this->formatSatCredentials($client)
                : null,
        ]);
    }

    public function edit(Client $client) 
    { 
        return Inertia::render('Clients/Edit', [
            'client' => $client,
            'sat_credentials' => Auth::user()->hasPermission('clients.sat_credentials')
                ? $this->formatSatCredentials($client)
                : null,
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

        if (isset($data['bancos']) && is_array($data['bancos'])) {
            $data['bancos'] = $this->persistBankContractFiles($request, $data['bancos'], $client->id);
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

    /**
     * Sube uno o varios contratos (PDF/Word hasta 200 MB) a una cuenta bancaria específica del afiliado.
     */
    public function storeBankContract(Request $request, Client $client, int $bankIndex)
    {
        @set_time_limit(300);

        $request->validate([
            'files' => 'required|array|min:1',
            'files.*' => 'required|file|mimes:pdf,doc,docx|max:204800',
        ]);

        $bancos = is_array($client->bancos) ? array_values($client->bancos) : [];
        if (!isset($bancos[$bankIndex]) || !is_array($bancos[$bankIndex])) {
            return response()->json(['error' => 'Cuenta bancaria no encontrada. Guarda primero los cambios del afiliado.'], 404);
        }

        $contratos = is_array($bancos[$bankIndex]['contratos'] ?? null)
            ? array_values($bancos[$bankIndex]['contratos'])
            : [];

        foreach ($request->file('files', []) as $uploadedFile) {
            $path = $uploadedFile->store("contratos-bancos/{$client->id}", 'public');
            $contratos[] = [
                'path' => $path,
                'name' => $uploadedFile->getClientOriginalName(),
                'ext' => strtolower($uploadedFile->getClientOriginalExtension()),
                'size' => (int) $uploadedFile->getSize(),
                'uploaded_at' => now()->toDateTimeString(),
            ];
        }

        $bancos[$bankIndex]['contratos'] = $contratos;
        $client->update(['bancos' => $bancos]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'contratos' => $contratos,
                'bancos' => $bancos,
            ]);
        }

        return redirect()->back()->with('success', 'Contrato(s) guardado(s) correctamente.');
    }

    /**
     * Recibe contratos pesados (hasta 5 GB) en bloques de 10 MB para evitar error 413 en Cloudflare/Nginx/PHP.
     */
    public function storeBankContractChunk(Request $request, Client $client, int $bankIndex)
    {
        @set_time_limit(300);

        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{8,64}$/'],
            'chunk_index' => 'required|integer|min:0|max:2000',
            'total_chunks' => 'required|integer|min:1|max:2000',
            'file_name' => 'required|string|max:255',
            'chunk' => 'required|file|max:25600',
        ]);

        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        if ($chunkIndex >= $totalChunks) {
            return response()->json(['error' => 'Índice de bloque inválido.'], 422);
        }

        $origName = basename(str_replace('\\', '/', $validated['file_name']));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'doc', 'docx'], true)) {
            return response()->json(['error' => 'Solo se permiten archivos PDF, DOC o DOCX.'], 422);
        }

        $bancos = is_array($client->bancos) ? array_values($client->bancos) : [];
        if (!isset($bancos[$bankIndex]) || !is_array($bancos[$bankIndex])) {
            return response()->json(['error' => 'Cuenta bancaria no encontrada. Guarda primero los cambios del afiliado.'], 404);
        }

        $uploadId = $validated['upload_id'];
        $partRelPath = "chunks/contratos/{$client->id}_{$bankIndex}_{$uploadId}.part";
        $partAbsPath = Storage::disk('local')->path($partRelPath);
        if (!is_dir(dirname($partAbsPath))) {
            @mkdir(dirname($partAbsPath), 0775, true);
        }

        if ($chunkIndex > 0 && !is_file($partAbsPath)) {
            return response()->json(['error' => 'La carga por bloques se interrumpió. Intenta subir el archivo nuevamente.'], 422);
        }

        $chunkFile = $request->file('chunk');
        $currentSize = ($chunkIndex > 0 && is_file($partAbsPath)) ? (int) filesize($partAbsPath) : 0;
        $maxBytes = 5 * 1024 * 1024 * 1024; // 5 GB
        if (($currentSize + (int) $chunkFile->getSize()) > $maxBytes) {
            @unlink($partAbsPath);
            return response()->json(['error' => 'El archivo excede el límite máximo de 5 GB.'], 422);
        }

        $in = fopen($chunkFile->getRealPath(), 'rb');
        $out = fopen($partAbsPath, $chunkIndex === 0 ? 'wb' : 'ab');
        if ($in === false || $out === false) {
            if (is_resource($in)) fclose($in);
            if (is_resource($out)) fclose($out);
            return response()->json(['error' => 'No se pudo escribir el bloque temporal en el servidor.'], 500);
        }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        if ($chunkIndex < $totalChunks - 1) {
            return response()->json([
                'success' => true,
                'done' => false,
                'chunk_index' => $chunkIndex,
            ]);
        }

        // Último bloque recibido: mover archivo ensamblado a storage/app/public/contratos-bancos/{client_id}
        $finalSize = (int) filesize($partAbsPath);
        $storedName = \Illuminate\Support\Str::random(32) . '.' . $ext;
        $finalRelPath = "contratos-bancos/{$client->id}/{$storedName}";
        $finalAbsPath = Storage::disk('public')->path($finalRelPath);
        if (!is_dir(dirname($finalAbsPath))) {
            @mkdir(dirname($finalAbsPath), 0775, true);
        }

        if (!@rename($partAbsPath, $finalAbsPath)) {
            if (!@copy($partAbsPath, $finalAbsPath)) {
                @unlink($partAbsPath);
                return response()->json(['error' => 'No se pudo guardar el archivo ensamblado.'], 500);
            }
            @unlink($partAbsPath);
        }

        $contratos = is_array($bancos[$bankIndex]['contratos'] ?? null)
            ? array_values($bancos[$bankIndex]['contratos'])
            : [];

        $contratos[] = [
            'path' => $finalRelPath,
            'name' => $origName,
            'ext' => $ext,
            'size' => $finalSize,
            'uploaded_at' => now()->toDateTimeString(),
        ];

        $bancos[$bankIndex]['contratos'] = $contratos;
        $client->update(['bancos' => $bancos]);

        return response()->json([
            'success' => true,
            'done' => true,
            'contratos' => $contratos,
            'bancos' => $bancos,
        ]);
    }

    /**
     * Visualiza en línea (o descarga con ?download=1) un contrato PDF o Word de un banco del afiliado.
     */
    public function viewBankContract(Request $request, Client $client, int $bankIndex, int $contractIndex)
    {
        $bancos = is_array($client->bancos) ? array_values($client->bancos) : [];
        $contract = $bancos[$bankIndex]['contratos'][$contractIndex] ?? null;

        if (!is_array($contract) || empty($contract['path'])) {
            abort(404, 'Contrato no encontrado.');
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($contract['path'])) {
            abort(404, 'El archivo del contrato no existe en el servidor.');
        }

        $absPath = $disk->path($contract['path']);
        $fileName = $contract['name'] ?? basename($absPath);
        $ext = strtolower((string) ($contract['ext'] ?? pathinfo($absPath, PATHINFO_EXTENSION)));

        if ($request->boolean('download')) {
            return response()->download($absPath, $fileName);
        }

        if ($ext === 'pdf') {
            return response()->file($absPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
            ]);
        }

        if (in_array($ext, ['doc', 'docx'], true)) {
            $convertedPdf = $this->convertWordToPdfCached($absPath, $client->id);
            if ($convertedPdf && is_file($convertedPdf)) {
                $pdfName = preg_replace('/\.(docx?|DOCX?)$/', '', $fileName) . '.pdf';
                return response()->file($convertedPdf, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . addslashes($pdfName) . '"',
                ]);
            }

            if ($ext === 'docx') {
                $html = $this->renderDocxAsHtmlPreview($absPath, $fileName, route('clients.bancos.contratos.view', [
                    'client' => $client->id,
                    'bankIndex' => $bankIndex,
                    'contractIndex' => $contractIndex,
                    'download' => 1,
                ]));
                return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
            }
        }

        return response()->download($absPath, $fileName);
    }

    /**
     * Elimina un contrato específico de una cuenta bancaria del afiliado y borra el archivo físico.
     */
    public function destroyBankContract(Request $request, Client $client, int $bankIndex, int $contractIndex)
    {
        $bancos = is_array($client->bancos) ? array_values($client->bancos) : [];
        $contract = $bancos[$bankIndex]['contratos'][$contractIndex] ?? null;

        if (!is_array($contract)) {
            return response()->json(['error' => 'Contrato no encontrado.'], 404);
        }

        $pathToDelete = $contract['path'] ?? null;
        array_splice($bancos[$bankIndex]['contratos'], $contractIndex, 1);
        $bancos[$bankIndex]['contratos'] = array_values($bancos[$bankIndex]['contratos']);

        $client->update(['bancos' => $bancos]);

        if ($pathToDelete) {
            Storage::disk('public')->delete($pathToDelete);
            $previewPath = "contratos-bancos/{$client->id}/previews/" . pathinfo($pathToDelete, PATHINFO_FILENAME) . '.pdf';
            Storage::disk('public')->delete($previewPath);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'contratos' => $bancos[$bankIndex]['contratos'],
                'bancos' => $bancos,
            ]);
        }

        return redirect()->back()->with('success', 'Contrato eliminado correctamente.');
    }

    /**
     * Sube imagen de verificación de acceso a banca y marca el banco como "Lista para depositar".
     */
    public function storeBankVerification(Request $request, Client $client, int $bankIndex)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:15360',
        ]);

        $bancos = is_array($client->bancos) ? array_values($client->bancos) : [];
        if (!isset($bancos[$bankIndex]) || !is_array($bancos[$bankIndex])) {
            return response()->json(['error' => 'Cuenta bancaria no encontrada. Guarda primero los cambios del afiliado.'], 404);
        }

        $oldPath = $bancos[$bankIndex]['verificacion_banca']['path'] ?? null;
        $uploadedFile = $request->file('image');
        $path = $uploadedFile->store("verificacion-banca/{$client->id}", 'public');

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        $verificacion = [
            'path' => $path,
            'name' => $uploadedFile->getClientOriginalName(),
            'uploaded_at' => now()->toDateTimeString(),
            'verified_by' => Auth::user()?->name,
        ];

        $bancos[$bankIndex]['verificacion_banca'] = $verificacion;
        $bancos[$bankIndex]['lista_para_depositar'] = true;
        $client->update(['bancos' => $bancos]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'verificacion_banca' => $verificacion,
                'lista_para_depositar' => true,
                'bancos' => $bancos,
            ]);
        }

        return redirect()->back()->with('success', 'Acceso a banca verificado. Cuenta lista para depositar.');
    }

    /**
     * Elimina la imagen de verificación de acceso a banca y quita la marca "Lista para depositar".
     */
    public function destroyBankVerification(Request $request, Client $client, int $bankIndex)
    {
        $bancos = is_array($client->bancos) ? array_values($client->bancos) : [];
        if (!isset($bancos[$bankIndex]) || !is_array($bancos[$bankIndex])) {
            return response()->json(['error' => 'Cuenta bancaria no encontrada.'], 404);
        }

        $oldPath = $bancos[$bankIndex]['verificacion_banca']['path'] ?? null;
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $bancos[$bankIndex]['verificacion_banca'] = null;
        $bancos[$bankIndex]['lista_para_depositar'] = false;
        $client->update(['bancos' => $bancos]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'verificacion_banca' => null,
                'lista_para_depositar' => false,
                'bancos' => $bancos,
            ]);
        }

        return redirect()->back()->with('success', 'Verificación de acceso banca eliminada.');
    }

    private function stripContractUploads(array $data): array
    {
        if (!empty($data['bancos']) && is_array($data['bancos'])) {
            foreach ($data['bancos'] as $idx => $b) {
                if (is_array($b)) {
                    unset($data['bancos'][$idx]['contratos_files']);
                    unset($data['bancos'][$idx]['verificacion_banca_file']);
                }
            }
        }
        return $data;
    }

    private function persistBankContractFiles(Request $request, array $bancos, int $clientId): array
    {
        $uploadedTree = $request->file('bancos', []);
        foreach ($bancos as $idx => $b) {
            if (!is_array($b)) {
                continue;
            }
            $contratos = is_array($b['contratos'] ?? null) ? array_values($b['contratos']) : [];
            $newFiles = $uploadedTree[$idx]['contratos_files'] ?? [];
            if (is_array($newFiles)) {
                foreach ($newFiles as $uploadedFile) {
                    if (!$uploadedFile || !$uploadedFile->isValid()) {
                        continue;
                    }
                    $path = $uploadedFile->store("contratos-bancos/{$clientId}", 'public');
                    $contratos[] = [
                        'path' => $path,
                        'name' => $uploadedFile->getClientOriginalName(),
                        'ext' => strtolower($uploadedFile->getClientOriginalExtension()),
                        'size' => (int) $uploadedFile->getSize(),
                        'uploaded_at' => now()->toDateTimeString(),
                    ];
                }
            }
            unset($bancos[$idx]['contratos_files']);
            $bancos[$idx]['contratos'] = $contratos;

            $verifFile = $uploadedTree[$idx]['verificacion_banca_file'] ?? null;
            if ($verifFile && $verifFile->isValid()) {
                $oldPath = $b['verificacion_banca']['path'] ?? null;
                $path = $verifFile->store("verificacion-banca/{$clientId}", 'public');
                if ($oldPath && $oldPath !== $path) {
                    Storage::disk('public')->delete($oldPath);
                }
                $bancos[$idx]['verificacion_banca'] = [
                    'path' => $path,
                    'name' => $verifFile->getClientOriginalName(),
                    'uploaded_at' => now()->toDateTimeString(),
                    'verified_by' => Auth::user()?->name,
                ];
                $bancos[$idx]['lista_para_depositar'] = true;
            } else {
                $hasImg = !empty($bancos[$idx]['verificacion_banca']['path']);
                $bancos[$idx]['lista_para_depositar'] = $hasImg;
            }
            unset($bancos[$idx]['verificacion_banca_file']);
        }

        return array_values($bancos);
    }

    /**
     * Convierte Word (.doc/.docx) a PDF en caché usando LibreOffice si está instalado en Ubuntu.
     */
    private function convertWordToPdfCached(string $absPath, int $clientId): ?string
    {
        if (!function_exists('exec')) {
            return null;
        }

        $soffice = null;
        foreach (['/usr/bin/soffice', '/usr/bin/libreoffice'] as $bin) {
            if (is_executable($bin)) {
                $soffice = $bin;
                break;
            }
        }
        if (!$soffice) {
            return null;
        }

        $relDir = "contratos-bancos/{$clientId}/previews";
        Storage::disk('public')->makeDirectory($relDir);
        $outDir = Storage::disk('public')->path($relDir);
        $baseNoExt = pathinfo($absPath, PATHINFO_FILENAME);
        $cachedPdf = $outDir . '/' . $baseNoExt . '.pdf';

        if (is_file($cachedPdf) && filemtime($cachedPdf) >= filemtime($absPath)) {
            return $cachedPdf;
        }

        $cmd = 'HOME=/tmp ' . escapeshellarg($soffice) . ' --headless --convert-to pdf --outdir ' . escapeshellarg($outDir) . ' ' . escapeshellarg($absPath) . ' 2>/dev/null';
        @exec($cmd);

        return is_file($cachedPdf) ? $cachedPdf : null;
    }

    /**
     * Fallback ligero sin dependencias para previsualizar .docx en navegador cuando LibreOffice no está instalado.
     */
    private function renderDocxAsHtmlPreview(string $absPath, string $fileName, string $downloadUrl): string
    {
        $bodyHtml = '';
        $zip = new \ZipArchive();
        if ($zip->open($absPath) === true) {
            $xmlStr = $zip->getFromName('word/document.xml');
            $zip->close();

            if (is_string($xmlStr) && $xmlStr !== '') {
                $dom = new \DOMDocument();
                if (@$dom->loadXML($xmlStr)) {
                    $xpath = new \DOMXPath($dom);
                    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
                    $body = $xpath->query('//w:body')->item(0);
                    if ($body) {
                        foreach ($body->childNodes as $node) {
                            if ($node->localName === 'p') {
                                $text = trim((string) $node->textContent);
                                if ($text !== '') {
                                    $bodyHtml .= '<p>' . e($text) . '</p>';
                                }
                            } elseif ($node->localName === 'tbl') {
                                $bodyHtml .= '<table>';
                                foreach ($xpath->query('.//w:tr', $node) as $tr) {
                                    $bodyHtml .= '<tr>';
                                    foreach ($xpath->query('./w:tc', $tr) as $tc) {
                                        $bodyHtml .= '<td>' . e(trim((string) $tc->textContent)) . '</td>';
                                    }
                                    $bodyHtml .= '</tr>';
                                }
                                $bodyHtml .= '</table>';
                            }
                        }
                    }
                }
            }
        }

        if ($bodyHtml === '') {
            $bodyHtml = '<p style="color:#64748b">No se pudo extraer vista previa de texto para este archivo. Usa el botón de descarga para abrirlo en Word.</p>';
        }

        $safeTitle = e($fileName);
        $safeDownload = e($downloadUrl);

        return "<!doctype html><html lang=\"es\"><head><meta charset=\"utf-8\"><title>{$safeTitle}</title>"
            . '<style>body{font-family:Inter,system-ui,sans-serif;background:#f8fafc;color:#1e293b;margin:0;padding:24px;line-height:1.6}'
            . '.bar{max-width:860px;margin:0 auto 16px;display:flex;justify-content:space-between;align-items:center;gap:12px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:12px 16px;font-size:13px}'
            . '.btn{background:#465FFF;color:#fff;text-decoration:none;padding:8px 14px;border-radius:8px;font-weight:600;white-space:nowrap}'
            . '.page{max-width:860px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:32px 36px;box-shadow:0 1px 3px rgba(0,0,0,.04)}'
            . 'p{margin:0 0 12px;white-space:pre-wrap}table{width:100%;border-collapse:collapse;margin:14px 0;font-size:13px}td{border:1px solid #cbd5e1;padding:6px 10px;vertical-align:top}</style></head>'
            . "<body><div class=\"bar\"><strong>{$safeTitle}</strong><a class=\"btn\" href=\"{$safeDownload}\">Descargar Word original</a></div>"
            . "<div class=\"page\">{$bodyHtml}</div></body></html>";
    }

    /**
     * Guarda archivos .cer, .key y contraseña cifrada para FIEL o CSD del afiliado en disco privado.
     */
    public function storeSatCredential(Request $request, Client $client, string $type)
    {
        $request->validate([
            'cer_file' => [
                'nullable',
                'file',
                'max:10240',
                function (string $attribute, $value, \Closure $fail) {
                    if ($value && strtolower((string) $value->getClientOriginalExtension()) !== 'cer') {
                        $fail('El archivo de certificado debe tener extensión .cer.');
                    }
                },
            ],
            'key_file' => [
                'nullable',
                'file',
                'max:10240',
                function (string $attribute, $value, \Closure $fail) {
                    if ($value && strtolower((string) $value->getClientOriginalExtension()) !== 'key') {
                        $fail('El archivo de llave privada debe tener extensión .key.');
                    }
                },
            ],
            'password' => 'nullable|string|max:255',
        ]);

        if (!$request->hasFile('cer_file') && !$request->hasFile('key_file') && !$request->filled('password')) {
            return back()->withErrors([
                $type => 'Selecciona al menos el archivo .cer, .key o escribe la contraseña.',
            ]);
        }

        $prefix = $type === 'fiel' ? 'fiel' : 'csd';
        $updates = [];

        if ($request->hasFile('cer_file')) {
            $cerFile = $request->file('cer_file');
            $oldCer = $client->{"{$prefix}_cer_path"};
            $cerPath = $cerFile->store("sat-credentials/{$client->id}/{$prefix}", 'local');
            if ($oldCer && $oldCer !== $cerPath) {
                Storage::disk('local')->delete($oldCer);
            }
            $updates["{$prefix}_cer_path"] = $cerPath;
            $updates["{$prefix}_cer_name"] = $cerFile->getClientOriginalName();
            $updates["{$prefix}_valid_to"] = $this->extractCerValidTo(Storage::disk('local')->path($cerPath));
        }

        if ($request->hasFile('key_file')) {
            $keyFile = $request->file('key_file');
            $oldKey = $client->{"{$prefix}_key_path"};
            $keyPath = $keyFile->store("sat-credentials/{$client->id}/{$prefix}", 'local');
            if ($oldKey && $oldKey !== $keyPath) {
                Storage::disk('local')->delete($oldKey);
            }
            $updates["{$prefix}_key_path"] = $keyPath;
            $updates["{$prefix}_key_name"] = $keyFile->getClientOriginalName();
        }

        if ($request->filled('password')) {
            $updates["{$prefix}_password"] = (string) $request->input('password');
        }

        $client->update($updates);

        $label = $prefix === 'fiel' ? 'FIEL (e.firma)' : 'CSD (Sellos Digitales)';
        return back()->with('success', "{$label} guardada correctamente.");
    }

    /**
     * Descarga el archivo .cer o .key de FIEL o CSD desde almacenamiento privado.
     */
    public function downloadSatCredential(Client $client, string $type, string $fileKind)
    {
        $prefix = $type === 'fiel' ? 'fiel' : 'csd';
        $path = $client->{"{$prefix}_{$fileKind}_path"};
        $name = $client->{"{$prefix}_{$fileKind}_name"} ?: "{$client->rfc}_{$prefix}.{$fileKind}";

        if (!$path || !Storage::disk('local')->exists($path)) {
            abort(404, 'Archivo no encontrado.');
        }

        return Storage::disk('local')->download($path, $name);
    }

    /**
     * Elimina los archivos .cer, .key y contraseña de FIEL o CSD del afiliado.
     */
    public function destroySatCredential(Client $client, string $type)
    {
        $prefix = $type === 'fiel' ? 'fiel' : 'csd';
        foreach (["{$prefix}_cer_path", "{$prefix}_key_path"] as $col) {
            if (!empty($client->{$col})) {
                Storage::disk('local')->delete($client->{$col});
            }
        }

        $client->update([
            "{$prefix}_cer_path" => null,
            "{$prefix}_cer_name" => null,
            "{$prefix}_key_path" => null,
            "{$prefix}_key_name" => null,
            "{$prefix}_password" => null,
            "{$prefix}_valid_to" => null,
        ]);

        $label = $prefix === 'fiel' ? 'FIEL (e.firma)' : 'CSD (Sellos Digitales)';
        return back()->with('success', "{$label} eliminada correctamente.");
    }

    private function formatSatCredentials(Client $client): array
    {
        $build = function (string $prefix) use ($client): array {
            $password = null;
            try {
                $password = $client->{"{$prefix}_password"};
            } catch (\Throwable) {
                $password = null;
            }

            return [
                'has_cer' => !empty($client->{"{$prefix}_cer_path"}),
                'cer_name' => $client->{"{$prefix}_cer_name"},
                'has_key' => !empty($client->{"{$prefix}_key_path"}),
                'key_name' => $client->{"{$prefix}_key_name"},
                'has_password' => $password !== null && $password !== '',
                'password' => $password,
                'valid_to' => $client->{"{$prefix}_valid_to"}?->format('Y-m-d'),
            ];
        };

        return [
            'fiel' => $build('fiel'),
            'csd' => $build('csd'),
        ];
    }

    private function extractCerValidTo(string $absPath): ?string
    {
        if (!function_exists('openssl_x509_parse') || !is_file($absPath)) {
            return null;
        }
        try {
            $raw = @file_get_contents($absPath);
            if ($raw === false || $raw === '') {
                return null;
            }
            $pem = str_contains($raw, 'BEGIN CERTIFICATE')
                ? $raw
                : "-----BEGIN CERTIFICATE-----\n" . chunk_split(base64_encode($raw), 64, "\n") . "-----END CERTIFICATE-----\n";
            $parsed = @openssl_x509_parse($pem);
            if (!is_array($parsed) || empty($parsed['validTo_time_t'])) {
                return null;
            }
            return date('Y-m-d', (int) $parsed['validTo_time_t']);
        } catch (\Throwable) {
            return null;
        }
    }

    // Helper privado para seguridad (DRY - Don't Repeat Yourself)
    private function authorizeUser(Client $client)
    { 
        if ($client->user_id !== Auth::id()) {
            abort(403, 'No tienes permiso para ver este cliente.');
        }
    }
}