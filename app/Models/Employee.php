<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'puesto',
        'pin',
        'hora_entrada',
        'tolerancia_minutos',
        'activo',
    ];

    protected $casts = [
        'tolerancia_minutos' => 'integer',
        'activo' => 'boolean',
    ];

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
