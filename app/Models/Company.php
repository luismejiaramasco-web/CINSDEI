<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
class Company extends Model
{
    protected $fillable = [
        'user_id',
        'nombre',
        'rfc',
        'direccion',
        'codigo_postal',
        'telefono',
        'email',
        'logo_path',
        'sat_regimen_fiscal',
        'csd_cer_path',
        'csd_key_path',
        'csd_password',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
