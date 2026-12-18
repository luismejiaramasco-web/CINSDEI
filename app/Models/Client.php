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
        'bancos' => 'array',
        'last_summary_at' => 'datetime', // Para manejar la fecha como objeto Carbon
        'fiel_password' => 'encrypted',
        'csd_password' => 'encrypted',
        'fiel_valid_to' => 'date:Y-m-d',
        'csd_valid_to' => 'date:Y-m-d',
    ];

    protected $hidden = [
        'fiel_password',
        'csd_password',
    ];

    /**
     * Campos que permiten asignación masiva.
     * He agregado ai_summary y last_summary_at al final.
     */
    protected $fillable = [
        'clave',
        'tipo_persona', 
        'rfc',
        'curp',
        'razon_social',
        'especialidades',
        'actividades_padron',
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
        'bancos',
        'user_id',
        'ai_summary',
        'last_summary_at',
        'sat_regimen_fiscal',
        'constancia_path',
        'fiel_cer_path',
        'fiel_cer_name',
        'fiel_key_path',
        'fiel_key_name',
        'fiel_password',
        'fiel_valid_to',
        'csd_cer_path',
        'csd_cer_name',
        'csd_key_path',
        'csd_key_name',
        'csd_password',
        'csd_valid_to',
    ];

    /**
     * Relación: Un cliente pertenece a un Usuario.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relación: Un cliente tiene muchos comentarios.
     */
    public function comments()
    {
        return $this->hasMany(ClientComment::class)->latest();
    }

    /**
     * Relación: Un cliente tiene muchos documentos organizados por mes y año.
     */
    public function documents()
    {
        return $this->hasMany(ClientDocument::class)->orderBy('year', 'desc')->orderBy('month', 'desc')->latest();
    }

    /**
     * Relación: Terminales Point de Mercado Pago asociadas al afiliado.
     */
    public function mpTerminals()
    {
        return $this->hasMany(MpTerminal::class);
    }

    /**
     * Relación: Créditos automotrices asociados al afiliado.
     */
    public function automotiveCredits()
    {
        return $this->hasMany(AutomotiveCredit::class)->orderBy('fecha_inicio');
    }

    /**
     * Relación: Movimientos automáticos registrados en la bitácora del afiliado.
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class)->orderByDesc('created_at')->orderByDesc('id');
    }
}