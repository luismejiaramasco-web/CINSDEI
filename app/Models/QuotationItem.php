<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $fillable = [
        'quotation_id',
        'product_id',
        'tax_id',
        'nombre_item',
        'descripcion_item',
        'sat_clave_prod_serv',
        'sat_clave_unidad',
        'cantidad',
        'precio_unitario',
        'discount_percentage',
        'discount_amount',
        'tax_amount',
        'subtotal',
        'total_con_tax',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }
}
