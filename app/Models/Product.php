<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'user_id',
        'codigo',
        'nombre',
        'modelo',
        'marca',
        'descripcion',
        'precio_unitario',
        'tipo',
        'sat_clave_prod_serv',
        'sat_clave_unidad',
        'tax_id',
        'comentarios',
    ];

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
