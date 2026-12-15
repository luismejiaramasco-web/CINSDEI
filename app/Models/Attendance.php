<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    public const TIPO_ENTRADA = 'entrada';
    public const TIPO_COMIDA_INICIO = 'comida_inicio';
    public const TIPO_COMIDA_FIN = 'comida_fin';
    public const TIPO_SALIDA = 'salida';

    public const TIPOS = [
        self::TIPO_ENTRADA => 'Entrada',
        self::TIPO_COMIDA_INICIO => 'Salida a comida',
        self::TIPO_COMIDA_FIN => 'Regreso de comida',
        self::TIPO_SALIDA => 'Salida',
    ];

    protected $fillable = [
        'employee_id',
        'tipo',
        'checked_at',
        'foto_path',
        'es_retardo',
        'minutos_retardo',
        'notas',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
        'es_retardo' => 'boolean',
        'minutos_retardo' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
