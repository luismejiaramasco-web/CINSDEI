<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tax extends Model
{
    protected $fillable = ['user_id', 'nombre', 'clave', 'tipo', 'tasa', 'exento'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
