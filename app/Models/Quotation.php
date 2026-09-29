<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quotation extends Model
{
    protected $fillable = [
        'user_id',
        'client_id',
        'serie_id',
        'folio',
        'moneda',
        'tipo_cambio',
        'terminos_pago',
        'uso_cfdi',
        'tipo_comprobante',
        'vendedor',
        'metodo_pago',
        'forma_pago',
        'incluye_iva',
        'subtotal',
        'iva',
        'total',
        'status',
        'uuid',
        'fecha_timbrado',
        'sello_sat',
        'sello_cfd',
        'no_certificado_sat',
        'xml_path',
        'cfdi_status',
        'cfdi_error',
        'notas',
        'vencimiento',
    ];

    protected $casts = [
        'fecha_timbrado' => 'datetime',
        'subtotal' => 'decimal:2',
        'iva' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }
}
