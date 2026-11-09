<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Company;
use App\Models\Quotation;
use App\Models\ClientComment;
use DOMDocument;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PhpCfdi\Credentials\Credential;
use XSLTProcessor;

class CfdiService
{
    protected FinkokService $finkokService;

    public function __construct(FinkokService $finkokService)
    {
        $this->finkokService = $finkokService;
    }

    /**
     * Limpia la razón social para cumplir con el estándar CFDI 4.0 (mayúsculas, sin régimen societario).
     */
    public function cleanLegalName(string $name): string
    {
        $name = mb_strtoupper(trim($name), 'UTF-8');
        
        // Lista de regímenes societarios comunes a remover según regla SAT CFDI 4.0
        $regimes = [
            '/\bS\.?\s?A\.?\s?P\.?\s?I\.?\s?DE\s?C\.?\s?V\.?\b/i',
            '/\bS\.?\s?A\.?\s?DE\s?C\.?\s?V\.?\b/i',
            '/\bS\.?\s?DE\s?R\.?\s?L\.?\s?DE\s?C\.?\s?V\.?\b/i',
            '/\bS\.?\s?DE\s?R\.?\s?L\.?\b/i',
            '/\bS\.?\s?A\.?\s?S\.?\s?DE\s?C\.?\s?V\.?\b/i',
            '/\bS\.?\s?A\.?\s?S\.?\b/i',
            '/\bS\.?\s?C\.?\s?P\.?\b/i',
            '/\bS\.?\s?C\.?\s?L\.?\b/i',
            '/\bS\.?\s?N\.?\s?C\.?\b/i',
            '/\bS\.?\s?A\.?\b/i',
            '/\bS\.?\s?C\.?\b/i',
            '/\bA\.?\s?C\.?\b/i',
            '/\bI\.?\s?A\.?\s?P\.?\b/i',
            '/\bS\.?\s?S\.?\s?S\.?\b/i',
            '/\bE\.?\s?I\.?\s?R\.?\s?L\.?\b/i',
        ];

        foreach ($regimes as $regime) {
            $name = preg_replace($regime, '', $name);
        }

        // Limpiar puntos, comas residuales y espacios dobles
        $name = trim(preg_replace('/[,\.\"]+/', '', $name));
        $name = preg_replace('/\s+/', ' ', $name);

        return $name;
    }

    /**
     * Valida los datos necesarios antes de timbrar.
     */
    public function validateQuotationForTimbrado(Quotation $quotation): array
    {
        $quotation->load(['client', 'serie', 'items.product', 'items.tax']);

        if ($quotation->cfdi_status === 'timbrada' && !empty($quotation->uuid)) {
            return ['valid' => false, 'error' => 'Esta cotización ya fue timbrada previamente. Folio Fiscal: ' . $quotation->uuid];
        }

        $company = Company::query()->where('user_id', $quotation->user_id)->first() ?: Company::query()->first();
        if (!$company) {
            return ['valid' => false, 'error' => 'No se ha configurado la información de la empresa emisora.'];
        }

        if (empty($company->rfc)) {
            return ['valid' => false, 'error' => 'La empresa emisora no tiene configurado su RFC.'];
        }
        if (empty($company->sat_regimen_fiscal)) {
            return ['valid' => false, 'error' => 'La empresa emisora no tiene configurado su Régimen Fiscal del SAT.'];
        }
        
        $emisorCp = $company->codigo_postal ?: $this->extractCp($company->direccion);
        if (empty($emisorCp)) {
            return ['valid' => false, 'error' => 'La empresa emisora no tiene configurado su Código Postal fiscal (Lugar de Expedición).'];
        }

        // Validar CSD
        if (empty($company->csd_cer_path) || empty($company->csd_key_path) || empty($company->csd_password)) {
            return ['valid' => false, 'error' => 'La empresa no cuenta con los archivos de Certificado de Sello Digital (CSD .cer, .key y contraseña) configurados.'];
        }

        $cerFullPath = Storage::disk('local')->path($company->csd_cer_path);
        $keyFullPath = Storage::disk('local')->path($company->csd_key_path);

        if (!file_exists($cerFullPath) || !file_exists($keyFullPath)) {
            return ['valid' => false, 'error' => 'Los archivos del CSD no se encuentran en el almacenamiento del servidor.'];
        }

        // Validar Cliente / Receptor
        $client = $quotation->client;
        if (!$client) {
            return ['valid' => false, 'error' => 'La cotización no tiene un cliente asociado.'];
        }
        if (empty($client->rfc)) {
            return ['valid' => false, 'error' => 'El cliente no tiene configurado su RFC.'];
        }
        if (empty($client->cp)) {
            return ['valid' => false, 'error' => 'El cliente no tiene configurado su Código Postal fiscal.'];
        }
        if (empty($client->sat_regimen_fiscal)) {
            return ['valid' => false, 'error' => 'El cliente no tiene asignado su Régimen Fiscal del SAT.'];
        }

        // Validar partidas
        if ($quotation->items->isEmpty()) {
            return ['valid' => false, 'error' => 'La cotización no contiene partidas para facturar.'];
        }

        foreach ($quotation->items as $idx => $item) {
            $num = $idx + 1;
            if (empty($item->sat_clave_prod_serv)) {
                return ['valid' => false, 'error' => "La partida #{$num} ('{$item->nombre_item}') no tiene Clave SAT de Producto/Servicio asignada."];
            }
            if (empty($item->sat_clave_unidad)) {
                return ['valid' => false, 'error' => "La partida #{$num} ('{$item->nombre_item}') no tiene Clave SAT de Unidad asignada."];
            }
            if ($item->cantidad <= 0) {
                return ['valid' => false, 'error' => "La partida #{$num} tiene una cantidad inválida."];
            }
        }

        return [
            'valid' => true,
            'company' => $company,
            'client' => $client,
            'emisor_cp' => $emisorCp,
            'cer_path' => $cerFullPath,
            'key_path' => $keyFullPath,
            'csd_password' => $company->csd_password,
        ];
    }

    /**
     * Extrae código postal de una cadena de dirección si no está en campo dedicado.
     */
    protected function extractCp(?string $direccion): ?string
    {
        if (empty($direccion)) return null;
        if (preg_match('/\b\d{5}\b/', $direccion, $matches)) {
            return $matches[0];
        }
        return null;
    }

    /**
     * Genera, sella y timbra la cotización ante Finkok.
     */
    public function timbrarCotizacion(Quotation $quotation, ?string $usoCfdi = null): array
    {
        $validation = $this->validateQuotationForTimbrado($quotation);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'message' => $validation['error'],
            ];
        }

        $company = $validation['company'];
        $client = $validation['client'];
        $emisorCp = $validation['emisor_cp'];

        // Cargar credenciales del CSD
        try {
            $credential = Credential::openFiles(
                $validation['cer_path'],
                $validation['key_path'],
                $validation['csd_password']
            );
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al abrir el Certificado CSD: ' . $e->getMessage(),
            ];
        }

        $usoCfdiFinal = $usoCfdi ?: ($quotation->uso_cfdi ?: 'G03');
        $quotation->update(['uso_cfdi' => $usoCfdiFinal]);

        try {
            // 1. Construir XML CFDI 4.0
            $dom = $this->buildCfdiDom($quotation, $company, $client, $emisorCp, $credential, $usoCfdiFinal);

            // 2. Generar Cadena Original
            $cadenaOriginal = $this->generateCadenaOriginal($dom);
            if (empty($cadenaOriginal)) {
                throw new Exception('No fue posible generar la Cadena Original del comprobante.');
            }

            // 3. Sellar con CSD
            $sello = $credential->sign($cadenaOriginal);
            $dom->documentElement->setAttribute('Sello', $sello);

            $sealedXml = $dom->saveXML();

            // 4. Enviar a Finkok
            $stampResult = $this->finkokService->stamp($sealedXml);

            if (!$stampResult['success']) {
                $quotation->update([
                    'cfdi_status' => 'error',
                    'cfdi_error' => $stampResult['error'],
                ]);

                return [
                    'success' => false,
                    'message' => 'Error de timbrado en Finkok: ' . $stampResult['error'],
                ];
            }

            // 5. Timbrado exitoso: Guardar XML timbrado
            $stampedData = $stampResult['data'];
            $stampedXml = $stampedData['xml'];
            $uuid = $stampedData['uuid'];
            $fechaTimbrado = !empty($stampedData['fecha']) ? date('Y-m-d H:i:s', strtotime($stampedData['fecha'])) : now();

            $xmlFileName = "cfdi/{$uuid}.xml";
            Storage::disk('public')->put($xmlFileName, $stampedXml);

            $quotation->update([
                'uuid' => $uuid,
                'fecha_timbrado' => $fechaTimbrado,
                'sello_sat' => $stampedData['sat_seal'],
                'sello_cfd' => $sello,
                'no_certificado_sat' => $stampedData['no_certificado_sat'],
                'xml_path' => $xmlFileName,
                'cfdi_status' => 'timbrada',
                'cfdi_error' => null,
            ]);

            // Registrar en comentarios del cliente
            ClientComment::create([
                'client_id' => $quotation->client_id,
                'user_id' => Auth::id() ?: $quotation->user_id,
                'content' => "Factura CFDI 4.0 Timbrada exitosamente: Folio Fiscal (UUID) {$uuid} para cotización {$quotation->serie->prefijo}{$quotation->folio}."
            ]);

            return [
                'success' => true,
                'message' => "Factura timbrada exitosamente. Folio Fiscal: {$uuid}",
                'uuid' => $uuid,
            ];
        } catch (Exception $e) {
            Log::error('Error en timbrado CFDI: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            $quotation->update([
                'cfdi_status' => 'error',
                'cfdi_error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Error al generar o sellar el CFDI: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Construye la estructura DOMDocument del XML CFDI 4.0.
     */
    protected function buildCfdiDom(
        Quotation $quotation,
        Company $company,
        Client $client,
        string $emisorCp,
        Credential $credential,
        string $usoCfdi
    ): DOMDocument {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;

        $cfdiNs = 'http://www.sat.gob.mx/cfd/4';
        $xsiNs = 'http://www.w3.org/2001/XMLSchema-instance';

        $comprobante = $dom->createElementNS($cfdiNs, 'cfdi:Comprobante');
        $dom->appendChild($comprobante);

        $comprobante->setAttributeNS($xsiNs, 'xsi:schemaLocation', 'http://www.sat.gob.mx/cfd/4 http://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd');
        $comprobante->setAttribute('Version', '4.0');

        if (!empty($quotation->serie?->prefijo)) {
            $comprobante->setAttribute('Serie', $quotation->serie->prefijo);
        }
        $comprobante->setAttribute('Folio', (string)$quotation->folio);
        $comprobante->setAttribute('Fecha', now()->format('Y-m-d\TH:i:s'));
        $comprobante->setAttribute('FormaPago', $quotation->forma_pago ?: '01');
        $comprobante->setAttribute('NoCertificado', $credential->certificate()->serialNumber()->bytes());
        $comprobante->setAttribute('Certificado', $credential->certificate()->pemAsOneLine());
        
        $subtotal = number_format((float)$quotation->subtotal, 2, '.', '');
        $total = number_format((float)$quotation->total, 2, '.', '');
        
        $comprobante->setAttribute('SubTotal', $subtotal);

        // Descuento global acumulado
        $totalDescuento = $quotation->items->sum('discount_amount');
        if ($totalDescuento > 0) {
            $comprobante->setAttribute('Descuento', number_format((float)$totalDescuento, 2, '.', ''));
        }

        $comprobante->setAttribute('Moneda', $quotation->moneda ?: 'MXN');
        if ($quotation->moneda && $quotation->moneda !== 'MXN' && $quotation->tipo_cambio > 0) {
            $comprobante->setAttribute('TipoCambio', number_format((float)$quotation->tipo_cambio, 4, '.', ''));
        }

        $comprobante->setAttribute('Total', $total);
        $comprobante->setAttribute('TipoDeComprobante', $quotation->tipo_comprobante ?: 'I');
        $comprobante->setAttribute('Exportacion', '01');
        $comprobante->setAttribute('MetodoPago', $quotation->metodo_pago ?: 'PUE');
        $comprobante->setAttribute('LugarExpedicion', $emisorCp);

        // Emisor
        $emisor = $dom->createElementNS($cfdiNs, 'cfdi:Emisor');
        $emisor->setAttribute('Rfc', strtoupper(trim($company->rfc)));
        $emisor->setAttribute('Nombre', $this->cleanLegalName($company->nombre));
        $emisor->setAttribute('RegimenFiscal', trim($company->sat_regimen_fiscal));
        $comprobante->appendChild($emisor);

        // Receptor
        $receptor = $dom->createElementNS($cfdiNs, 'cfdi:Receptor');
        $receptor->setAttribute('Rfc', strtoupper(trim($client->rfc)));
        $receptor->setAttribute('Nombre', $this->cleanLegalName($client->razon_social));
        $receptor->setAttribute('DomicilioFiscalReceptor', trim($client->cp));
        $receptor->setAttribute('RegimenFiscalReceptor', trim($client->sat_regimen_fiscal));
        $receptor->setAttribute('UsoCFDI', trim($usoCfdi));
        $comprobante->appendChild($receptor);

        // Conceptos
        $conceptos = $dom->createElementNS($cfdiNs, 'cfdi:Conceptos');
        $comprobante->appendChild($conceptos);

        $impuestosTrasladadosAgrupados = [];

        foreach ($quotation->items as $item) {
            $concepto = $dom->createElementNS($cfdiNs, 'cfdi:Concepto');
            $concepto->setAttribute('ClaveProdServ', $item->sat_clave_prod_serv);
            if (!empty($item->product?->codigo)) {
                $concepto->setAttribute('NoIdentificacion', $item->product->codigo);
            }
            $concepto->setAttribute('Cantidad', number_format((float)$item->cantidad, 2, '.', ''));
            $concepto->setAttribute('ClaveUnidad', $item->sat_clave_unidad);
            $concepto->setAttribute('Descripcion', trim($item->nombre_item . ($item->descripcion_item ? " - {$item->descripcion_item}" : '')));
            
            $valorUnitario = number_format((float)$item->precio_unitario, 2, '.', '');
            $baseSubtotal = (float)$item->cantidad * (float)$item->precio_unitario;
            $importe = number_format($baseSubtotal, 2, '.', '');
            
            $concepto->setAttribute('ValorUnitario', $valorUnitario);
            $concepto->setAttribute('Importe', $importe);

            if ($item->discount_amount > 0) {
                $concepto->setAttribute('Descuento', number_format((float)$item->discount_amount, 2, '.', ''));
            }

            // Impuestos del concepto
            $tax = $item->tax;
            if ($tax && !$tax->exento && $tax->tasa > 0) {
                $concepto->setAttribute('ObjetoImp', '02'); // Sí objeto de impuesto

                $impuestosConcepto = $dom->createElementNS($cfdiNs, 'cfdi:Impuestos');
                $trasladosConcepto = $dom->createElementNS($cfdiNs, 'cfdi:Traslados');
                
                $baseGravable = (float)$item->subtotal; // Base después de descuento
                $tasaDecimal = (float)$tax->tasa / 100;
                $tasaStr = number_format($tasaDecimal, 6, '.', '');
                $importeImpuesto = number_format((float)$item->tax_amount, 2, '.', '');

                $trasladoConcepto = $dom->createElementNS($cfdiNs, 'cfdi:Traslado');
                $trasladoConcepto->setAttribute('Base', number_format($baseGravable, 2, '.', ''));
                $trasladoConcepto->setAttribute('Impuesto', '002'); // IVA
                $trasladoConcepto->setAttribute('TipoFactor', 'Tasa');
                $trasladoConcepto->setAttribute('TasaOCuota', $tasaStr);
                $trasladoConcepto->setAttribute('Importe', $importeImpuesto);

                $trasladosConcepto->appendChild($trasladoConcepto);
                $impuestosConcepto->appendChild($trasladosConcepto);
                $concepto->appendChild($impuestosConcepto);

                // Agrupar impuestos para el totalizador del comprobante
                $tasaKey = '002_' . $tasaStr;
                if (!isset($impuestosTrasladadosAgrupados[$tasaKey])) {
                    $impuestosTrasladadosAgrupados[$tasaKey] = [
                        'base' => 0,
                        'impuesto' => '002',
                        'tipo_factor' => 'Tasa',
                        'tasa_cuota' => $tasaStr,
                        'importe' => 0,
                    ];
                }
                $impuestosTrasladadosAgrupados[$tasaKey]['base'] += $baseGravable;
                $impuestosTrasladadosAgrupados[$tasaKey]['importe'] += (float)$item->tax_amount;
            } else {
                $concepto->setAttribute('ObjetoImp', '01'); // No objeto de impuesto
            }

            $conceptos->appendChild($concepto);
        }

        // Impuestos Globales del Comprobante
        if (!empty($impuestosTrasladadosAgrupados)) {
            $totalTrasladados = number_format((float)$quotation->iva, 2, '.', '');
            $impuestosGlobal = $dom->createElementNS($cfdiNs, 'cfdi:Impuestos');
            $impuestosGlobal->setAttribute('TotalImpuestosTrasladados', $totalTrasladados);

            $trasladosGlobal = $dom->createElementNS($cfdiNs, 'cfdi:Traslados');

            foreach ($impuestosTrasladadosAgrupados as $agrupado) {
                $traslado = $dom->createElementNS($cfdiNs, 'cfdi:Traslado');
                $traslado->setAttribute('Base', number_format($agrupado['base'], 2, '.', ''));
                $traslado->setAttribute('Impuesto', $agrupado['impuesto']);
                $traslado->setAttribute('TipoFactor', $agrupado['tipo_factor']);
                $traslado->setAttribute('TasaOCuota', $agrupado['tasa_cuota']);
                $traslado->setAttribute('Importe', number_format($agrupado['importe'], 2, '.', ''));
                $trasladosGlobal->appendChild($traslado);
            }

            $impuestosGlobal->appendChild($trasladosGlobal);
            $comprobante->appendChild($impuestosGlobal);
        }

        return $dom;
    }

    /**
     * Genera la cadena original a partir del DOM del CFDI 4.0 utilizando el XSLT del SAT.
     */
    public function generateCadenaOriginal(DOMDocument $dom): string
    {
        $xsltPath = resource_path('sat/xslt/cadenaoriginal_4_0.xslt');
        
        $xsl = new DOMDocument();
        $xsl->load($xsltPath);

        $processor = new XSLTProcessor();
        $processor->importStylesheet($xsl);

        return trim($processor->transformToXml($dom));
    }

    /**
     * Genera la URL para el Código QR según el estándar del SAT.
     */
    public function generateQrUrl(Quotation $quotation): string
    {
        $company = Company::query()->where('user_id', $quotation->user_id)->first() ?: Company::query()->first();
        $re = $company ? strtoupper($company->rfc) : '';
        $rr = $quotation->client ? strtoupper($quotation->client->rfc) : '';
        $tt = number_format((float)$quotation->total, 6, '.', '');
        $id = $quotation->uuid ?: '';
        $fe = substr($quotation->sello_cfd ?: '', -8);

        return "https://verificacfdi.facturaelectronica.sat.gob.mx/default.aspx?id={$id}&re={$re}&rr={$rr}&tt={$tt}&fe={$fe}";
    }
}
