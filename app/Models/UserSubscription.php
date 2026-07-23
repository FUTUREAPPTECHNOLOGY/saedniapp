<?php

namespace App\Models;

use App\Enums\ActivationType;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class UserSubscription extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'vehicle_id',
        'subscription_plan_id',
        'status',
        'activation_type',
        'includes_towing',
        'includes_rental_car',
        'towing_uses_remaining',
        'total_price',
        'inspection_fee_paid',
        'inspection_completed_at',
        'starts_at',
        'activated_at',
        'expires_at',
        'cancelled_at',
        'renewed_from_id',
    ];

    protected $casts = [
        'status'                  => SubscriptionStatus::class,
        'activation_type'         => ActivationType::class,
        'includes_towing'         => 'boolean',
        'includes_rental_car'     => 'boolean',
        'towing_uses_remaining'   => 'integer',
        'total_price'             => 'decimal:2',
        'inspection_fee_paid'     => 'boolean',
        'inspection_completed_at' => 'datetime',
        'starts_at'               => 'datetime',
        'activated_at'            => 'datetime',
        'expires_at'              => 'datetime',
        'cancelled_at'            => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'user_subscription_id');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(UserSubscription::class, 'renewed_from_id');
    }

    public function isPendingInspection(): bool
    {
        return $this->status === SubscriptionStatus::PENDING_INSPECTION;
    }

    public function isInspected(): bool
    {
        return $this->status === SubscriptionStatus::INSPECTED;
    }

    public function isPending(): bool
    {
        return $this->status === SubscriptionStatus::PENDING;
    }

    public function isActive(): bool
    {
        return $this->status === SubscriptionStatus::ACTIVE;
    }

    public function isExpired(): bool
    {
        return $this->status === SubscriptionStatus::EXPIRED;
    }

    public function isCancelled(): bool
    {
        return $this->status === SubscriptionStatus::CANCELLED;
    }

    public function isImmediateActivation(): bool
    {
        return $this->activation_type === ActivationType::IMMEDIATE;
    }

    public function isDelayedActivation(): bool
    {
        return $this->activation_type === ActivationType::DELAYED;
    }

    public function hasFreeTowing(): bool
    {
        return $this->includes_towing && $this->towing_uses_remaining > 0;
    }

    public function isNearExpiry(): bool
    {
        return $this->isActive() && $this->expires_at !== null && now()->diffInDays($this->expires_at, false) <= 30;
    }

    public function activationDueDate(): \Carbon\Carbon
    {
        return $this->starts_at->copy()->addDays(60);
    }

    public function daysUntilActive(): int
    {
        if (!$this->isPending()) {
            return 0;
        }
        return max(0, (int) now()->diffInDays($this->activationDueDate(), false));
    }
}
