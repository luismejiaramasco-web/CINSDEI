<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntranetAnnouncement extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'celebrated_user_id',
        'title',
        'body',
        'image_path',
        'category',
        'is_pinned',
        'notify_push',
        'expires_at',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'notify_push' => 'boolean',
        'expires_at' => 'date:Y-m-d',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function celebratedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'celebrated_user_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(IntranetPostReaction::class, 'announcement_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(IntranetPostComment::class, 'announcement_id')->orderBy('created_at');
    }
}
