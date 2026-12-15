<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZenfiReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'clave',
        'nombre_completo',
        'fecha_consulta',
        'puntos',
        'estatus_calificacion',
        'cuentas_activas',
        'consultas_buro',
        'alertas',
        'puntualidad',
        'uso_creditos',
        'anos_experiencia',
        'detalle_cuentas',
        'images',
        'ai_analysis',
        'ai_generated_at',
    ];

    protected $casts = [
        'fecha_consulta' => 'date:Y-m-d',
        'puntos' => 'integer',
        'cuentas_activas' => 'integer',
        'consultas_buro' => 'integer',
        'alertas' => 'integer',
        'puntualidad' => 'float',
        'uso_creditos' => 'float',
        'anos_experiencia' => 'integer',
        'detalle_cuentas' => 'array',
        'images' => 'array',
        'ai_analysis' => 'array',
        'ai_generated_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
