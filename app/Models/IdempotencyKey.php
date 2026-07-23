<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdempotencyKey extends Model
{
    protected $fillable = [
        'key',
        'user_id',
        'method',
        'path',
        'request_hash',
        'response_status',
        'response_body',
        'expires_at',
    ];

    protected $casts = [
        'response_status' => 'integer',
        'expires_at'      => 'datetime',
    ];

    public const PLACEHOLDER_STATUS = 0;
    public const PLACEHOLDER_TTL_MINUTES = 10;
    public const CACHE_TTL_HOURS = 24;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPlaceholder(): bool
    {
        return $this->response_status === self::PLACEHOLDER_STATUS;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
