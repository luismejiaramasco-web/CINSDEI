<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ClientDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'user_id',
        'document_type',
        'title',
        'file_path',
        'file_name',
        'file_extension',
        'file_size',
        'year',
        'month',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'file_size' => 'integer',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Elimina el archivo físico solo si ningún otro registro de expediente lo referencia.
     */
    public function deleteFileIfUnreferenced(): void
    {
        if (!$this->file_path) {
            return;
        }

        $stillUsed = static::where('file_path', $this->file_path)
            ->where('id', '!=', $this->id)
            ->exists();

        if (!$stillUsed) {
            Storage::disk('public')->delete($this->file_path);
        }
    }
}

