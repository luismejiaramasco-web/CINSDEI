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
        $products = Product::select('id', 'codigo', 'nombre', 'descripcion', 'precio_unitario', 'tax_id')->get();
        $taxes = \App\Models\Tax::select('id', 'nombre', 'tasa', 'exento')->get();

        return Inertia::render('Quotations/Create', [
            'clients' => $clients,
            'series' => $series,
            'products' => $products,
            'taxes' => $taxes,
            'catalogs' => [
                'monedas' => $this->satService->getMonedas(),
                'metodos_pago' => $this->satService->getMetodosPago(),
                'formas_pago' => $this->satService->getFormasPago(),
                'uso_cfdi' => $this->satService->getUsosCfdi(),
                'regimenes' => $this->satService->getRegimenes(),
            ]
        ]);
    }

    public function store(StoreQuotationRequest $request)
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($validated) {
            $serie = Serie::lockForUpdate()->find($validated['serie_id']);
            $folio = $serie->ultimo_folio + 1;

            $quotationSubtotal = 0;
            $quotationTaxTotal = 0;

            // 2. Pre-cargar impuestos para evitar N+1
            $taxIds = collect($validated['items'])->pluck('tax_id')->filter()->unique();
            $taxes = \App\Models\Tax::whereIn('id', $taxIds)->get()->keyBy('id');

            $itemsToCreate = [];
            foreach ($validated['items'] as $itemData) {
                $baseSubtotal = $itemData['cantidad'] * $itemData['precio_unitario'];
                $discountPercentage = $itemData['discount_percentage'] ?? 0;
                $discountAmount = $baseSubtotal * ($discountPercentage / 100);
                $itemSubtotal = $baseSubtotal - $discountAmount;
                
                $itemTaxAmount = 0;

                if (!empty($itemData['tax_id'])) {
                    $tax = $taxes->get($itemData['tax_id']);
                    if ($tax && !$tax->exento) {
                        $itemTaxAmount = $itemSubtotal * ($tax->tasa / 100);
                    }
                }

                $itemsToCreate[] = array_merge($itemData, [
                    'discount_amount' => $discountAmount,
                    'subtotal' => $itemSubtotal,
                    'tax_amount' => $itemTaxAmount,
                    'total_con_tax' => $itemSubtotal + $itemTaxAmount
                ]);

                $quotationSubtotal += $itemSubtotal;
                $quotationTaxTotal += $itemTaxAmount;
            }

            $quotation = Quotation::create([
                'user_id' => Auth::id(),
                'client_id' => $validated['client_id'],
                'serie_id' => $validated['serie_id'],
                'folio' => $folio,
                'moneda' => $validated['moneda'],
                'tipo_cambio' => $validated['tipo_cambio'],
                'terminos_pago' => $validated['terminos_pago'] ?? 'Contado',
                'vendedor' => Auth::user()->name,
                'metodo_pago' => $validated['metodo_pago'] ?? 'PPD',
                'forma_pago' => $validated['forma_pago'] ?? '99',
                'incluye_iva' => $quotationTaxTotal > 0,
                'subtotal' => $quotationSubtotal,
                'iva' => $quotationTaxTotal,
                'total' => $quotationSubtotal + $quotationTaxTotal,
                'status' => 'enviado',
                'notas' => $validated['notas'],
                'vencimiento' => $validated['vencimiento'],
            ]);

            foreach ($itemsToCreate as $itemData) {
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
            GenerateClientAiSummary::dispatch($quotation->client);

            return redirect()->route('quotations.index')->with('success', "Cotización {$serie->prefijo}{$folio} creada.");
        });
    }

    public function edit(Quotation $quotation)
    {
        $quotation->load(['items', 'client', 'serie']);

        $clients = Client::select('id', 'razon_social', 'rfc')->get();
        $series = Serie::select('id', 'prefijo', 'ultimo_folio')->get();
        $products = Product::select('id', 'codigo', 'nombre', 'descripcion', 'precio_unitario', 'tax_id')->get();
        $taxes = \App\Models\Tax::select('id', 'nombre', 'tasa', 'exento')->get();

        return Inertia::render('Quotations/Edit', [
            'quotation' => $quotation,
            'clients' => $clients,
            'series' => $series,
            'products' => $products,
            'taxes' => $taxes,
            'catalogs' => [
                'monedas' => $this->satService->getMonedas(),
                'metodos_pago' => $this->satService->getMetodosPago(),
                'formas_pago' => $this->satService->getFormasPago(),
                'uso_cfdi' => $this->satService->getUsosCfdi(),
                'regimenes' => $this->satService->getRegimenes(),
            ]
        ]);
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation)
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($validated, $quotation) {
            $quotationSubtotal = 0;
            $quotationTaxTotal = 0;

            // 2. Pre-cargar impuestos para evitar N+1
            $taxIds = collect($validated['items'])->pluck('tax_id')->filter()->unique();
            $taxes = \App\Models\Tax::whereIn('id', $taxIds)->get()->keyBy('id');

            $itemsToCreate = [];
            foreach ($validated['items'] as $itemData) {
                $baseSubtotal = $itemData['cantidad'] * $itemData['precio_unitario'];
                $discountPercentage = $itemData['discount_percentage'] ?? 0;
                $discountAmount = $baseSubtotal * ($discountPercentage / 100);
                $itemSubtotal = $baseSubtotal - $discountAmount;

                $itemTaxAmount = 0;

                if (!empty($itemData['tax_id'])) {
                    $tax = $taxes->get($itemData['tax_id']);
                    if ($tax && !$tax->exento) {
                        $itemTaxAmount = $itemSubtotal * ($tax->tasa / 100);
                    }
                }

                $itemsToCreate[] = [
                    'product_id' => $itemData['product_id'] ?? null,
                    'tax_id' => $itemData['tax_id'] ?? null,
                    'nombre_item' => $itemData['nombre_item'],
                    'descripcion_item' => $itemData['descripcion_item'],
                    'cantidad' => $itemData['cantidad'],
                    'precio_unitario' => $itemData['precio_unitario'],
                    'discount_percentage' => $discountPercentage,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $itemSubtotal,
                    'tax_amount' => $itemTaxAmount,
                    'total_con_tax' => $itemSubtotal + $itemTaxAmount
                ];

                $quotationSubtotal += $itemSubtotal;
                $quotationTaxTotal += $itemTaxAmount;
            }

            $quotation->update([
                'client_id' => $validated['client_id'],
                'moneda' => $validated['moneda'],
                'tipo_cambio' => $validated['tipo_cambio'],
                'terminos_pago' => $validated['terminos_pago'] ?? 'Contado',
                'subtotal' => $quotationSubtotal,
                'iva' => $quotationTaxTotal,
                'total' => $quotationSubtotal + $quotationTaxTotal,
                'status' => 'enviado', // Asegurar que pase a enviado al actualizar
                'notas' => $validated['notas'],
                'vencimiento' => $validated['vencimiento'],
            ]);

            // Reemplazar partidas
            $quotation->items()->delete();
            foreach ($itemsToCreate as $itemData) {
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
        if (empty($quotation->xml_path) || !\Illuminate\Support\Facades\Storage::disk('public')->exists($quotation->xml_path)) {
            return redirect()->back()->with('error', 'El archivo XML timbrado no se encuentra disponible.');
        }

        $fileName = "Factura_{$quotation->serie?->prefijo}{$quotation->folio}_{$quotation->uuid}.xml";
        return \Illuminate\Support\Facades\Storage::disk('public')->download($quotation->xml_path, $fileName);
    }

    public function viewPdf(Quotation $quotation)
    {
        $pdf = $this->generatePdf($quotation);
        $prefix = $quotation->cfdi_status === 'timbrada' ? 'Factura' : 'Cotizacion';
        return $pdf->stream("{$prefix}_{$quotation->serie?->prefijo}{$quotation->folio}.pdf");
    }

    public function downloadPdf(Quotation $quotation)
    {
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
        $quotation->delete();
        return redirect()->route('quotations.index')->with('success', 'Cotización eliminada correctamente.');
    }

    public function markAsAccepted(Quotation $quotation)
    {
        $quotation->update(['status' => 'aceptado']);

        // Registrar en historial del cliente
        ClientComment::create([
            'client_id' => $quotation->client_id,
            'user_id' => Auth::id(),
            'content' => "✅ Cotización Aceptada: {$quotation->serie->prefijo}{$quotation->folio} | Monto: $" . number_format($quotation->total, 2) . " {$quotation->moneda}."
        ]);

        // Regenerar resumen inteligente en segundo plano
        GenerateClientAiSummary::dispatch($quotation->client);

        return redirect()->route('quotations.index')->with('success', 'Cotización marcada como aceptada.');
    }

    public function sendEmail(Request $request, Quotation $quotation)
    {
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
            $pdfName = "Cotizacion_{$quotation->serie->prefijo}{$quotation->folio}.pdf";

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
                'content' => "📧 Cotización Enviada por Correo: {$quotation->serie->prefijo}{$quotation->folio} a {$clientEmail}."
            ]);

            return back()->with('success', 'Cotización enviada correctamente a ' . $clientEmail);
        } catch (\Exception $e) {
            return back()->with('error', 'Error al enviar el correo: ' . $e->getMessage());
        }
    }
}
