<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MpTerminal extends Model
{
    use HasFactory;

    public const HITOS_CATALOG = [
        ['key' => 'base_100', 'grupo' => 'Premio base', 'label' => 'Hito $100', 'meta' => 'Facturar $100 y 2 cobros únicos', 'premio' => 150.00],
        ['key' => 'base_2000', 'grupo' => 'Premio base', 'label' => 'Hito $2,000', 'meta' => 'Facturar $2,000 y 3 cobros únicos', 'premio' => 200.00],
        ['key' => 'base_10000', 'grupo' => 'Premio base', 'label' => 'Hito $10,000', 'meta' => 'Facturar $10,000 y 5 cobros únicos', 'premio' => 400.00],
        ['key' => 'nc_100', 'grupo' => 'Nuevo Cliente', 'label' => 'NC $100', 'meta' => 'Nuevo cliente, $100 y 2 cobros únicos', 'premio' => 100.00],
        ['key' => 'nc_2000', 'grupo' => 'Nuevo Cliente', 'label' => 'NC $2,000', 'meta' => 'Nuevo cliente, $2,000 y 3 cobros únicos', 'premio' => 550.00],
        ['key' => 'nc_10000', 'grupo' => 'Nuevo Cliente', 'label' => 'NC $10,000', 'meta' => 'Nuevo cliente, $10,000 y 5 cobros únicos', 'premio' => 800.00],
        ['key' => 'nc_75000', 'grupo' => 'Nuevo Cliente', 'label' => 'NC $75,000', 'meta' => 'Nuevo cliente, $75,000 y 10 cobros únicos', 'premio' => 2000.00],
        ['key' => 'nc_200000', 'grupo' => 'Nuevo Cliente', 'label' => 'NC $200,000', 'meta' => 'Nuevo cliente, $200,000 y 15 cobros únicos', 'premio' => 2500.00],
        ['key' => 'nc_500000', 'grupo' => 'Nuevo Cliente', 'label' => 'NC $500,000', 'meta' => 'Nuevo cliente, $500,000 y 15 cobros únicos', 'premio' => 4000.00],
    ];

    protected $fillable = [
        'client_id',
        'folio',
        'serie',
        'fecha_recibida',
        'tramito',
        'nombre',
        'nombre_comercial',
        'telefono',
        'email',
        'direccion',
        'fecha_registro',
        'observaciones',
        'cobros_unicos',
        'pago_corte_1',
        'pago_corte_2',
        'hitos',
    ];

    protected $casts = [
        'fecha_recibida' => 'date:Y-m-d',
        'fecha_registro' => 'date:Y-m-d',
        'cobros_unicos' => 'integer',
        'pago_corte_1' => 'float',
        'pago_corte_2' => 'float',
        'hitos' => 'array',
    ];

    protected $appends = [
        'total_pagado',
        'total_hitos',
        'verificacion',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function getTotalPagadoAttribute(): float
    {
        return round((float) $this->pago_corte_1 + (float) $this->pago_corte_2, 2);
    }

    public function getTotalHitosAttribute(): float
    {
        $hitos = is_array($this->hitos) ? $this->hitos : [];
        $total = 0.0;

        foreach (self::HITOS_CATALOG as $item) {
            $entry = $hitos[$item['key']] ?? null;
            if (is_array($entry) && !empty($entry['cumplido'])) {
                $total += isset($entry['importe']) && is_numeric($entry['importe'])
                    ? (float) $entry['importe']
                    : $item['premio'];
            }
        }

        return round($total, 2);
    }

    public function getVerificacionAttribute(): float
    {
        return round($this->total_pagado - $this->total_hitos, 2);
    }
}
