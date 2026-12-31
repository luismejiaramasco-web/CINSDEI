<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatDownloadLog extends Model
{
    protected $fillable = [
        'client_id',
        'period',
        'doc_type',
        'status',
        'file_path',
        'screenshot_path',
        'error_message',
        'attempts',
        'downloaded_at',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'downloaded_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
