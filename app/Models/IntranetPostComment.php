<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntranetPostComment extends Model
{
    protected $fillable = [
        'announcement_id',
        'user_id',
        'body',
    ];

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(IntranetAnnouncement::class, 'announcement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
