<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    /**
     * CONVERSIÓN DE TIPOS (Casting)
     */
    protected $casts = [
        'contactos' => 'array',
        'last_summary_at' => 'datetime', // Para manejar la fecha como objeto Carbon
    ];

    /**
     * Campos que permiten asignación masiva.
     * He agregado ai_summary y last_summary_at al final.
     */
    protected $fillable = [
        'tipo_persona', 
        'rfc',
        'razon_social',
        'regimen_fiscal',
        'cp',
        'calle',
        'numero_ext',
        'numero_int',
        'colonia',
        'municipio',
        'estado',
        'telefono',
        'email',
        'contactos',
        'user_id',
        'ai_summary',
        'last_summary_at',
        'sat_regimen_fiscal',
        'constancia_path',
        'remote_access_system',
        'remote_access_id',
        'remote_access_password',
    ];

    /**
     * Relación: Un cliente pertenece a un Usuario.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relación: Un cliente tiene muchas cotizaciones.
     */
    public function quotations()
    {
        return $this->hasMany(Quotation::class)->latest();
    }

    /**
     * Relación: Un cliente tiene muchos comentarios.
     */
    public function comments()
    {
        return $this->hasMany(ClientComment::class)->latest();
    }
}