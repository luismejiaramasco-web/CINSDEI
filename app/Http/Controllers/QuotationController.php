<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Client;
use App\Models\Serie;
use App\Models\Product;
use App\Models\Company;
use App\Http\Requests\StoreQuotationRequest;
use App\Http\Requests\UpdateQuotationRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\SatCatalogService;
use App\Models\ClientComment;
use App\Services\AiSummaryService;
use App\Jobs\GenerateClientAiSummary;
use Illuminate\Support\Facades\Mail;
use App\Mail\QuotationMail;

class QuotationController extends Controller
{
    protected $satService;
    protected $aiService;

    public function __construct(SatCatalogService $satService, AiSummaryService $aiService)
    {
        $this->satService = $satService;
        $this->aiService = $aiService;
        $this->authorizeResource(Quotation::class);
    }

    public function index()
    {
        $quotations = Quotation::with(['client', 'serie'])
            ->latest()
            ->paginate(10);

        return Inertia::render('Quotations/Index', [
            'quotations' => $quotations
        ]);
    }

    public function create()
    {
        $clients = Client::select('id', 'razon_social', 'rfc')->get();
        $series = Serie::select('id', 'prefijo', 'ultimo_folio')->get();
        $products = Product::select('id', 'codigo', 'nombre', 'descripcion', 'precio_unitario', 'tax_id', 'sat_clave_prod_serv', 'sat_clave_unidad')->get();
        $taxes = \App\Models\Tax::select('id', 'nombre', 'tasa', 'exento')->get();

        return Inertia::render('Quotations/Create', [
            'clients' => $clients,
            'series' => $series,
            'products' => $products,
            'taxes' => $taxes,
            'catalogs' => [
                'monedas' => $this->satService->getMonedas(),
            ]
        ]);
    }

    public function store(StoreQuotationRequest $request)
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($validated) {
            $serie = Serie::lockForUpdate()->find($validated['serie_id']);
            $folio = $serie->ultimo_folio + 1;

            $calc = $this->calculateItems($validated['items']);

            $quotation = Quotation::create([
                'user_id' => Auth::id(),
                'client_id' => $validated['client_id'],
                'serie_id' => $validated['serie_id'],
                'folio' => $folio,
                'moneda' => $validated['moneda'],
                'tipo_cambio' => $validated['tipo_cambio'],
                'terminos_pago' => $validated['terminos_pago'] ?? 'Contado',
                'vendedor' => Auth::user()?->name ?? 'Sistema',
                'metodo_pago' => $validated['metodo_pago'] ?? 'PPD',
                'forma_pago' => $validated['forma_pago'] ?? '99',
                'incluye_iva' => $calc['iva'] > 0,
                'subtotal' => $calc['subtotal'],
                'iva' => $calc['iva'],
                'total' => $calc['total'],
                'status' => 'enviado',
                'notas' => $validated['notas'] ?? null,
                'vencimiento' => $validated['vencimiento'] ?? null,
            ]);

            foreach ($calc['items'] as $itemData) {
                $quotation->items()->create($itemData);
            }

            $serie->update(['ultimo_folio' => $folio]);

            // Registrar en historial del cliente
            ClientComment::create([
                'client_id' => $quotation->client_id,
                'user_id' => Auth::id(),
                'content' => "📑 Cotización Generada: {$serie->prefijo}{$folio} | Total: $" . number_format($quotation->total, 2) . " {$quotation->moneda}. \n📄 Visor PDF: " . route('quotations.view', $quotation->id)
            ]);

            // Regenerar resumen inteligente en segundo plano
            if ($quotation->client) {
                GenerateClientAiSummary::dispatch($quotation->client);
            }

            return redirect()->route('quotations.index')->with('success', "Cotización {$serie->prefijo}{$folio} creada.");
        });
    }

    public function edit(Quotation $quotation)
    {
        if ($quotation->cfdi_status === 'timbrada') {
            return redirect()->route('quotations.show', $quotation->id)
                ->with('error', 'No es posible editar una cotización que ya ha sido timbrada ante el SAT.');
        }

        $quotation->load(['items', 'client', 'serie']);

        $clients = Client::select('id', 'razon_social', 'rfc')->get();
        $series = Serie::select('id', 'prefijo', 'ultimo_folio')->get();
        $products = Product::select('id', 'codigo', 'nombre', 'descripcion', 'precio_unitario', 'tax_id', 'sat_clave_prod_serv', 'sat_clave_unidad')->get();
        $taxes = \App\Models\Tax::select('id', 'nombre', 'tasa', 'exento')->get();

        return Inertia::render('Quotations/Edit', [
            'quotation' => $quotation,
            'clients' => $clients,
            'series' => $series,
            'products' => $products,
            'taxes' => $taxes,
            'catalogs' => [
                'monedas' => $this->satService->getMonedas(),
            ]
        ]);
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation)
    {
        if ($quotation->cfdi_status === 'timbrada') {
            return redirect()->route('quotations.show', $quotation->id)
                ->with('error', 'No es posible modificar una cotización que ya ha sido timbrada ante el SAT.');
        }

        $validated = $request->validated();

        return DB::transaction(function () use ($validated, $quotation) {
            $calc = $this->calculateItems($validated['items']);

            $quotation->update([
                'client_id' => $validated['client_id'],
                'moneda' => $validated['moneda'],
                'tipo_cambio' => $validated['tipo_cambio'],
                'terminos_pago' => $validated['terminos_pago'] ?? 'Contado',
                'incluye_iva' => $calc['iva'] > 0,
                'subtotal' => $calc['subtotal'],
                'iva' => $calc['iva'],
                'total' => $calc['total'],
                'notas' => $validated['notas'] ?? null,
                'vencimiento' => $validated['vencimiento'] ?? null,
            ]);

            // Reemplazar partidas
            $quotation->items()->delete();
            foreach ($calc['items'] as $itemData) {
                $quotation->items()->create($itemData);
            }

            return redirect()->route('quotations.index')->with('success', "Cotización actualizada correctamente.");
        });
    }

    public function show(Quotation $quotation)
    {
        $quotation->load(['client', 'serie', 'items.product', 'items.tax']);
        return Inertia::render('Quotations/Show', [
            'quotation' => $quotation,
            'usos_cfdi' => $this->satService->getUsosCfdi(),
        ]);
    }

    public function timbrar(Request $request, Quotation $quotation, \App\Services\CfdiService $cfdiService)
    {
        $this->authorize('update', $quotation);

        $request->validate([
            'uso_cfdi' => 'nullable|string|max:10',
        ]);

        $usoCfdi = $request->input('uso_cfdi');
        $result = $cfdiService->timbrarCotizacion($quotation, $usoCfdi);

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }

    public function downloadXml(Quotation $quotation)
    {
        $this->authorize('view', $quotation);

        if (empty($quotation->xml_path) || !\Illuminate\Support\Facades\Storage::disk('public')->exists($quotation->xml_path)) {
            return redirect()->back()->with('error', 'El archivo XML timbrado no se encuentra disponible.');
        }

        $fileName = "Factura_{$quotation->serie?->prefijo}{$quotation->folio}_{$quotation->uuid}.xml";
        return \Illuminate\Support\Facades\Storage::disk('public')->download($quotation->xml_path, $fileName);
    }

    public function viewPdf(Quotation $quotation)
    {
        $this->authorize('view', $quotation);

        $pdf = $this->generatePdf($quotation);
        $prefix = $quotation->cfdi_status === 'timbrada' ? 'Factura' : 'Cotizacion';
        return $pdf->stream("{$prefix}_{$quotation->serie?->prefijo}{$quotation->folio}.pdf");
    }

    public function downloadPdf(Quotation $quotation)
    {
        $this->authorize('view', $quotation);

        $pdf = $this->generatePdf($quotation);
        $prefix = $quotation->cfdi_status === 'timbrada' ? 'Factura' : 'Cotizacion';
        return $pdf->download("{$prefix}_{$quotation->serie?->prefijo}{$quotation->folio}.pdf");
    }

    private function generatePdf(Quotation $quotation)
    {
        $quotation->load(['client', 'serie', 'items.product', 'items.tax']);
        $company = Company::where('user_id', $quotation->user_id)->first() ?: Company::first();

        $qrCodeSvg = null;
        $cadenaOriginalTfd = null;

        if ($quotation->cfdi_status === 'timbrada' && !empty($quotation->uuid)) {
            $cfdiService = app(\App\Services\CfdiService::class);
            $qrUrl = $cfdiService->generateQrUrl($quotation);

            try {
                $qrCodeSvg = base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(130)->margin(0)->generate($qrUrl));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Error generating QR for PDF: ' . $e->getMessage());
            }

            $fechaTimbre = $quotation->fecha_timbrado ? $quotation->fecha_timbrado->format('Y-m-d\TH:i:s') : '';
            $cadenaOriginalTfd = "||1.1|{$quotation->uuid}|{$fechaTimbre}|FIN1203015JA|{$quotation->sello_cfd}|{$quotation->no_certificado_sat}||";
        }
        
        $data = [
            'quotation' => $quotation,
            'company' => $company,
            'qrCodeSvg' => $qrCodeSvg,
            'cadenaOriginalTfd' => $cadenaOriginalTfd,
        ];

        return Pdf::loadView('pdf.quotation', $data);
    }

    public function destroy(Quotation $quotation)
    {
        if ($quotation->cfdi_status === 'timbrada') {
            return redirect()->route('quotations.index')
                ->with('error', 'No es posible eliminar una cotización que ya ha sido timbrada ante el SAT.');
        }

        $quotation->delete();
        return redirect()->route('quotations.index')->with('success', 'Cotización eliminada correctamente.');
    }

    public function markAsAccepted(Quotation $quotation)
    {
        $this->authorize('update', $quotation);

        $quotation->update(['status' => 'aceptado']);

        // Registrar en historial del cliente
        $prefijo = $quotation->serie?->prefijo ?? '';
        ClientComment::create([
            'client_id' => $quotation->client_id,
            'user_id' => Auth::id(),
            'content' => "✅ Cotización Aceptada: {$prefijo}{$quotation->folio} | Monto: $" . number_format($quotation->total, 2) . " {$quotation->moneda}."
        ]);

        // Regenerar resumen inteligente en segundo plano
        if ($quotation->client) {
            GenerateClientAiSummary::dispatch($quotation->client);
        }

        return redirect()->route('quotations.index')->with('success', 'Cotización marcada como aceptada.');
    }

    public function sendEmail(Request $request, Quotation $quotation)
    {
        $this->authorize('update', $quotation);

        $request->validate([
            'email_to' => 'required|email',
            'email_cc' => 'nullable|email',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240', // Max 10MB per file
        ]);

        $user = Auth::user();
        $settings = $user->smtp_settings;

        if (empty($settings['host']) || empty($settings['username'])) {
            return back()->with('error', 'Por favor, configura tu servidor de correo en tu Perfil antes de enviar cotizaciones.');
        }

        $clientEmail = $request->input('email_to');
        $ccEmail = $request->input('email_cc');
        $subject = $request->input('subject');
        $bodyText = $request->input('body');
        $uploadedAttachments = $request->file('attachments') ?? [];

        try {
            $password = !empty($settings['password']) ? decrypt($settings['password']) : '';

            // Configurar el mailer dinámicamente
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => $settings['host'],
                'mail.mailers.smtp.port' => $settings['port'],
                'mail.mailers.smtp.encryption' => $settings['encryption'] ?: null,
                'mail.mailers.smtp.username' => $settings['username'],
                'mail.mailers.smtp.password' => $password,
                'mail.from.address' => $settings['username'],
                'mail.from.name' => $user->name,
            ]);

            // Forzar que Laravel olvide cualquier configuración previa en memoria
            Mail::purge('smtp');

            // Generar el PDF
            $pdf = $this->generatePdf($quotation);
            $pdfData = $pdf->output();
            $prefijo = $quotation->serie?->prefijo ?? '';
            $pdfName = "Cotizacion_{$prefijo}{$quotation->folio}.pdf";

            // Enviar el correo
            $mail = Mail::to($clientEmail);
            if ($ccEmail) {
                $mail->cc($ccEmail);
            }
            
            $mail->send(new QuotationMail($quotation, $subject, $bodyText, $pdfData, $pdfName, $uploadedAttachments));

            // Registrar en historial del cliente
            ClientComment::create([
                'client_id' => $quotation->client_id,
                'user_id' => $user->id,
                'content' => "📧 Cotización Enviada por Correo: {$prefijo}{$quotation->folio} a {$clientEmail}."
            ]);

            return back()->with('success', 'Cotización enviada correctamente a ' . $clientEmail);
        } catch (\Exception $e) {
            return back()->with('error', 'Error al enviar el correo: ' . $e->getMessage());
        }
    }

    /**
     * Calcula importes, descuentos e impuestos redondeados por partida y total,
     * e inyecta claves SAT desde el producto si están ausentes.
     */
    private function calculateItems(array $itemsData): array
    {
        $taxIds = collect($itemsData)->pluck('tax_id')->filter()->unique();
        $taxes = \App\Models\Tax::whereIn('id', $taxIds)->get()->keyBy('id');

        $productIds = collect($itemsData)->pluck('product_id')->filter()->unique();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $itemsToCreate = [];
        $quotationSubtotal = 0;
        $quotationTaxTotal = 0;

        foreach ($itemsData as $itemData) {
            $cantidad = (float) ($itemData['cantidad'] ?? 1);
            $precioUnitario = (float) ($itemData['precio_unitario'] ?? 0);
            $baseSubtotal = round($cantidad * $precioUnitario, 2);

            $discountPercentage = (float) ($itemData['discount_percentage'] ?? 0);
            $discountAmount = round($baseSubtotal * ($discountPercentage / 100), 2);
            $itemSubtotal = round($baseSubtotal - $discountAmount, 2);

            $itemTaxAmount = 0;
            if (!empty($itemData['tax_id'])) {
                $tax = $taxes->get($itemData['tax_id']);
                if ($tax && !$tax->exento) {
                    $itemTaxAmount = round($itemSubtotal * ($tax->tasa / 100), 2);
                }
            }

            $product = !empty($itemData['product_id']) ? $products->get($itemData['product_id']) : null;
            $claveProdServ = $itemData['sat_clave_prod_serv'] ?? ($product?->sat_clave_prod_serv ?? null);
            $claveUnidad = $itemData['sat_clave_unidad'] ?? ($product?->sat_clave_unidad ?? null);

            $itemsToCreate[] = [
                'product_id' => $itemData['product_id'] ?? null,
                'tax_id' => $itemData['tax_id'] ?? null,
                'nombre_item' => $itemData['nombre_item'],
                'descripcion_item' => $itemData['descripcion_item'] ?? null,
                'sat_clave_prod_serv' => $claveProdServ,
                'sat_clave_unidad' => $claveUnidad,
                'cantidad' => $cantidad,
                'precio_unitario' => $precioUnitario,
                'discount_percentage' => $discountPercentage,
                'discount_amount' => $discountAmount,
                'subtotal' => $itemSubtotal,
                'tax_amount' => $itemTaxAmount,
                'total_con_tax' => round($itemSubtotal + $itemTaxAmount, 2),
            ];

            $quotationSubtotal += $itemSubtotal;
            $quotationTaxTotal += $itemTaxAmount;
        }

        return [
            'items' => $itemsToCreate,
            'subtotal' => round($quotationSubtotal, 2),
            'iva' => round($quotationTaxTotal, 2),
            'total' => round($quotationSubtotal + $quotationTaxTotal, 2),
        ];
    }
}
