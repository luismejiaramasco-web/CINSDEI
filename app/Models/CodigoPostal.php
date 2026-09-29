<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CodigoPostal extends Model
{
    use HasFactory;

    // IMPORTANTE: Si al importar el archivo SQL la tabla se llamó 'sepomex', deja esta línea.
    // Si la tabla se llama 'codigos_postales' o de otra forma, cambia 'sepomex' por ese nombre.
    protected $table = 'sepomex'; 

    public $timestamps = false;

    // Aquí mapeamos las columnas exactas que vi en tu imagen
    protected $fillable = [
        'cp',           // Tu columna de Código Postal
        'asentamiento', // Tu columna de Colonia
        'municipio',    // Tu columna de Municipio
        'estado',       // Tu columna de Estado
        'ciudad',       // Agregué ciudad también por si la necesitas
        'zona'          // Agregué zona (Urbano/Rural)
    ];
}