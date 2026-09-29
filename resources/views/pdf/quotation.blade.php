<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cotización_{{ $quotation->serie->prefijo }}{{ $quotation->folio }}</title>
    <style>
        /* CORE RESET */
        @page { margin: 1.2cm 1.2cm 1.5cm 1.2cm; }

        @font-face {
            font-family: 'Poppins';
            src: url("{{ storage_path('fonts/Poppins-Bold.ttf') }}") format("truetype");
            font-weight: bold;
            font-style: normal;
        }
        @font-face {
            font-family: 'Poppins';
            src: url("{{ storage_path('fonts/Poppins-ExtraBold.ttf') }}") format("truetype");
            font-weight: 800;
            font-style: normal;
        }

        body {
            font-family: 'Poppins', sans-serif;
            font-weight: bold; 
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #1e293b; 
            font-size: 10px;
            line-height: 1.4;
        }

        /* BARRA DE BRANDING */
        .branding-bar {
            width: 100%;
            height: 4px;
            margin-bottom: 15px;
        }
        .b-item { float: left; height: 4px; width: 25%; }
        .bg-blue { background-color: #0091DA; }
        .bg-red { background-color: #E30613; }
        .bg-green { background-color: #84BD00; }
        .bg-gold { background-color: #FFC20E; }

        /* HEADER */
        .header-table {
            width: 100%;
            margin-bottom: 15px;
        }
        .title-main {
            font-size: 22px;
            font-weight: 800; 
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0;
        }
        .folio-blue {
            font-size: 12px;
            color: #0091DA;
            font-weight: 800;
            letter-spacing: 1px;
            margin-top: 4px;
        }

        .company-name {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .company-meta {
            font-size: 9px;
            font-weight: bold;
            color: #334155;
        }

        /* GRID DE INFORMACIÓN */
        .info-grid {
            width: 100%;
            margin-bottom: 15px;
            border-top: 2px solid #f1f5f9;
            border-bottom: 2px solid #f1f5f9;
            padding: 8px 0;
        }
        .info-col {
            width: 50%;
            vertical-align: top;
        }
        .section-label {
            font-size: 9px;
            font-weight: 800;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }
        .v-sep {
            border-left: 2px solid #f1f5f9;
            padding-left: 30px;
        }

        /* TABLA DE ITEMS */
        .table-rounded-wrapper {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 10px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }
        .items-table thead th {
            background-color: #0f172a;
            color: #ffffff;
            padding: 8px 12px;
            text-align: left;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .items-table tbody td {
            padding: 8px 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
            font-weight: bold;
        }
        .item-title {
            font-weight: 800;
            color: #0f172a;
            font-size: 11px;
        }
        .item-desc {
            font-size: 10px;
            color: #475569;
            margin-top: 5px;
            line-height: 1.2;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        /* TOTALES */
        .grand-total-row {
            background-color: #0f172a;
        }
        .grand-total-row td {
            color: #ffffff !important;
            font-weight: 800;
            padding: 10px 15px;
        }

        /* NOTAS Y FOOTER */
        .notes-content {
            font-size: 10px;
            font-weight: bold;
            color: #1e293b;
            background-color: #f8fafc;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            white-space: pre-wrap;
            word-wrap: break-word;
            line-height: 0.85;
        }

        .base-contact {
            position: fixed;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            border-top: 2px solid #f1f5f9;
            padding-top: 15px;
            font-size: 9px;
            color: #0f172a;
            font-weight: 800;
        }
        .summary-box {
            margin-top: 15px;
        }
    </style>
</head>
<body>

    <div class="branding-bar">
        <div class="b-item bg-blue"></div>
        <div class="b-item bg-red"></div>
        <div class="b-item bg-green"></div>
        <div class="b-item bg-gold"></div>
    </div>
    
    <table class="header-table">
        <tr>
            <td style="width: 65%;">
                <img src="{{ base_path('public/logo_pdf.png') }}" style="max-height: 50px; margin-bottom: 12px;">

                <div class="company-name">{{ $company->nombre ?? 'AgendaSipNet' }}</div>
                <div style="font-size: 9px; color: #E30613; font-weight: 800; margin-bottom: 5px; text-transform: uppercase;">Trabajamos de corazón para ti.</div>
                <div class="company-meta">
                    RFC: {{ $company->rfc ?? 'N/A' }} | Tel: 55-55-84-17-90<br>
                    WhatsApp: 55-33-51-57-24<br>
                    {{ $company->direccion ?? '' }}
                </div>
            </td>
            <td style="width: 35%; text-align: right; vertical-align: bottom;">
                <h1 class="title-main">Cotización</h1>
                <div class="folio-blue">#{{ $quotation->serie->prefijo }}{{ str_pad($quotation->folio, 4, '0', STR_PAD_LEFT) }}</div>
                <div style="font-size: 10px; font-weight: 800; color: #475569; margin-top: 5px; text-transform: uppercase;">
                    Emitido: {{ $quotation->created_at->format('d/m/Y') }}
                </div>
            </td>
        </tr>
    </table>

    <table class="info-grid">
        <tr>
            <td class="info-col">
                <div class="section-label">Cliente / Receptor</div>
                <div style="font-size: 14px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">{{ $quotation->client->razon_social }}</div>
                <div style="font-size: 10px; color: #1e293b;">
                    RFC: {{ $quotation->client->rfc ?? 'N/A' }}<br>
                    {{ $quotation->client->direccion ?? 'Sin domicilio registrado' }}
                </div>
            </td>
            <td class="info-col v-sep">
                <div class="section-label">Detalles Comerciales</div>
                <table style="width: 100%;">
                    <tr>
                        <td style="color: #64748b; font-weight: 800;">Vencimiento:</td>
                        <td style="text-align: right; font-weight: 800;">{{ $quotation->vencimiento ? \Carbon\Carbon::parse($quotation->vencimiento)->format('d/m/Y') : '7 días' }}</td>
                    </tr>
                    <tr>
                        <td style="color: #64748b; font-weight: 800;">Moneda:</td>
                        <td style="text-align: right; font-weight: 800;">{{ $quotation->moneda }}</td>
                    </tr>
                    <tr>
                        <td style="color: #64748b; font-weight: 800;">Ejecutivo:</td>
                        <td style="text-align: right; font-weight: 800;">{{ $quotation->user->name }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="table-rounded-wrapper">
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 6%; text-align: center;">ID</th>
                    <th style="width: 10%; text-align: center;">CANT.</th>
                    <th style="width: 48%;">CONCEPTO</th>
                    @if($show_internal ?? false)
                        <th style="width: 12%; text-align: right; background-color: #1e293b;">COSTO</th>
                        <th style="width: 12%; text-align: right; background-color: #1e293b;">UTILIDAD</th>
                    @endif
                    <th style="width: 18%; text-align: right;">P. UNITARIO</th>
                    <th style="width: 18%; text-align: right;">IMPORTE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($quotation->items as $index => $item)
                <tr>
                    <td style="text-align: center; color: #64748b;">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</td>
                    <td style="text-align: center; font-weight: 800;">{{ number_format($item->cantidad, 2) }}</td>
                    <td>
                        <div class="item-title">{{ $item->nombre_item }}</div>
                        @if($item->descripcion_item)
                            <div class="item-desc">{!! nl2br(e($item->descripcion_item)) !!}</div>
                        @endif
                        @if($item->discount_percentage > 0)
                            <div style="font-size: 8px; color: #E30613; font-weight: bold; margin-top: 2px;">
                                Descuento: {{ number_format($item->discount_percentage, 0) }}% (-${{ number_format($item->discount_amount, 2) }})
                            </div>
                        @endif
                    </td>
                    @if($show_internal ?? false)
                        <td style="text-align: right; color: #64748b;">${{ number_format($item->precio_costo, 2) }}</td>
                        <td style="text-align: right; color: #059669;">${{ number_format($item->precio_unitario - $item->precio_costo, 2) }}</td>
                    @endif
                    <td style="text-align: right;">${{ number_format($item->precio_unitario, 2) }}</td>
                    <td style="text-align: right; font-weight: 800;">${{ number_format($item->subtotal, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="summary-box" style="margin-top: 15px;">
        <div class="table-rounded-wrapper" style="width: 280px; margin-left: auto;">
            <table class="items-table">
                <tr>
                    <td style="background-color: #f8fafc; color: #64748b; width: 45%; border-bottom: 1px solid #e2e8f0;">Subtotal</td>
                    <td style="text-align: right; width: 55%; font-weight: 800;">${{ number_format($quotation->subtotal, 2) }}</td>
                </tr>
                @if($quotation->iva > 0)
                <tr>
                    <td style="background-color: #f8fafc; color: #64748b; border-bottom: 1px solid #e2e8f0;">IVA (16%)</td>
                    <td style="text-align: right; font-weight: 800;">${{ number_format($quotation->iva, 2) }}</td>
                </tr>
                @endif
                @if($show_internal ?? false)
                <tr>
                    @php
                        $totalCosto = $quotation->items->sum(fn($i) => $i->precio_costo * $i->cantidad);
                        $totalUtilidad = $quotation->subtotal - $totalCosto;
                    @endphp
                    <td style="background-color: #ecfdf5; color: #059669; border-bottom: 1px solid #e2e8f0;">Utilidad Total</td>
                    <td style="text-align: right; font-weight: 800; background-color: #ecfdf5; color: #059669; border-bottom: 1px solid #e2e8f0;">${{ number_format($totalUtilidad, 2) }}</td>
                </tr>
                @endif
                <tr class="grand-total-row">
                    <td style="text-transform: uppercase;">Total Neto</td>
                    <td style="font-size: 16px; text-align: right;">${{ number_format($quotation->total, 2) }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="footer-wrap">
        <div class="section-label">Notas y Condiciones</div>
        <div class="notes-content">{!! $quotation->notas ? nl2br(e($quotation->notas)) : 'Esta cotización tiene una validez de 7 días naturales.' !!}</div>
    </div>

    <div class="base-contact">
        {{ $company->nombre ?? '' }} &bull; {{ $company->email ?? '' }}
    </div>

</body>
</html>