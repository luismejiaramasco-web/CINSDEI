<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cotización</title>
</head>
<body style="font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333; line-height: 1.6; margin: 0; padding: 0; background-color: #f4f7f6;">
    <div style="max-width: 650px; margin: 40px auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #eaeaea;">
        
        <!-- HEADER -->
        <div style="text-align: center; padding: 20px;">
            <img src="{{ asset('logo_pdf.png') }}" alt="Logo" style="max-height: 60px;">
        </div>

        <!-- TÍTULO -->
        <div style="background-color: #0f172a; padding: 15px; text-align: center;">
            <h1 style="color: #ffffff; margin: 0; font-size: 22px; font-weight: 700; font-family: Georgia, serif; letter-spacing: 0.5px;">Tu Propuesta de Cotización</h1>
        </div>

        <!-- CONTENIDO -->
        <div style="padding: 30px 40px; font-size: 15px; color: #333;">
            <div style="margin-bottom: 20px;">
                {!! $templateText !!}
            </div>

            <!-- CAJA GRIS DE DETALLES -->
            <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-top: 25px; margin-bottom: 25px;">
                <table style="width: 100%; font-size: 14px; color: #333; border-collapse: collapse;" cellspacing="0" cellpadding="6">
                    <tr>
                        <td style="width: 120px; color: #64748b; vertical-align: top;">Servicio:</td>
                        <td style="font-weight: bold; vertical-align: top;">
                            @if($quotation->items && $quotation->items->count() > 0)
                                {{ $quotation->items->first()->nombre_item }}
                                @if($quotation->items->count() > 1)
                                    <span style="color: #94a3b8; font-size: 12px; font-weight: normal;">(y {{ $quotation->items->count() - 1 }} más)</span>
                                @endif
                            @else
                                Servicios Varios
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="color: #64748b;">Cotización ID:</td>
                        <td style="font-weight: bold;">{{ $quotation->serie->prefijo }}{{ str_pad($quotation->folio, 4, '0', STR_PAD_LEFT) }}</td>
                    </tr>
                    <tr>
                        <td style="color: #64748b;">Precio Total:</td>
                        <td style="font-weight: bold;">${{ number_format($quotation->total, 2) }} {{ $quotation->moneda }}</td>
                    </tr>
                </table>
            </div>
        </div>
        
        <!-- FOOTER -->
        <div style="background-color: #f8fafc; padding: 20px 40px; border-top: 1px solid #e2e8f0; text-align: center;">
            <p style="margin: 0; font-size: 11px; color: #94a3b8; font-style: italic;">
                *Este mensaje fue generado automáticamente por el sistema de control.*
            </p>
        </div>
    </div>
</body>
</html>
