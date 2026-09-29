<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientComment extends Model
{
    use HasFactory;

    protected $fillable = ['client_id', 'user_id', 'content', 'file_path'];

    // Un comentario pertenece a un usuario (el que lo escribió)
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}