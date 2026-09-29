<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Serie extends Model
{
    protected $fillable = [
        'user_id',
        'nombre',
        'prefijo',
        'ultimo_folio',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
