<?php

namespace App\Models;

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    protected $fillable = [
        'payable_type',
        'payable_id',
        'user_id',
        'invoice_id',
        'session_id',
        'customer_reference',
        'payment_id',
        'payment_url',
        'expires_at',
        'amount',
        'currency',
        'status',
        'purpose',
        'paid_at',
        'failure_reason',
        'gateway_response',
        'last_webhook_at',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'status'           => PaymentStatus::class,
        'purpose'          => PaymentPurpose::class,
        'paid_at'          => 'datetime',
        'expires_at'       => 'datetime',
        'gateway_response' => 'array',
        'last_webhook_at'  => 'datetime',
    ];

    public function isExpired(): bool
    {
        return $this->status === PaymentStatus::EXPIRED
            || ($this->expires_at && $this->expires_at->isPast());
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::PAID;
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::PENDING;
    }

    public function isFailed(): bool
    {
        return $this->status === PaymentStatus::FAILED;
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::PENDING);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::PAID);
    }

    public function scopeByPurpose(Builder $query, PaymentPurpose $purpose): Builder
    {
        return $query->where('purpose', $purpose);
    }
}
