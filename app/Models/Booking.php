<?php

namespace App\Models;

use App\Enums\BookingPeriod;
use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Booking extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'user_subscription_id',
        'status',
        'scheduled_date',
        'scheduled_time',
        'time_period',
        'notes',
        'towing_requested',
        'towing_cost',
        'rental_car_requested',
        'pickup_location',
        'admin_notes',
        'confirmed_at',
        'completed_at',
        'cancelled_at',
        'towing_paid',
        'original_scheduled_date',
        'original_scheduled_time',
        'original_time_period',
        'rescheduled_at',
        'reschedule_count',
    ];

    protected $casts = [
        'status'                  => BookingStatus::class,
        'time_period'             => BookingPeriod::class,
        'scheduled_date'          => 'date',
        'original_scheduled_date' => 'date',
        'towing_requested'        => 'boolean',
        'towing_cost'             => 'decimal:2',
        'rental_car_requested'    => 'boolean',
        'confirmed_at'            => 'datetime',
        'completed_at'            => 'datetime',
        'cancelled_at'            => 'datetime',
        'rescheduled_at'          => 'datetime',
        'towing_paid'             => 'boolean',
        'reschedule_count'        => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(UserSubscription::class, 'user_subscription_id');
    }

    public function report(): HasOne
    {
        return $this->hasOne(Report::class);
    }

    public function rental(): HasOne
    {
        return $this->hasOne(CarRental::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function isPending(): bool
    {
        return $this->status === BookingStatus::PENDING;
    }

    public function isCompleted(): bool
    {
        return $this->status === BookingStatus::COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === BookingStatus::CANCELLED;
    }

    public function isRescheduled(): bool
    {
        return $this->rescheduled_at !== null;
    }

    public function requestedServicesCount(): int
    {
        return (int) $this->towing_requested + (int) $this->rental_car_requested;
    }

    public function hasMultipleRequestedServices(): bool
    {
        return $this->requestedServicesCount() > 1;
    }

    public function isReplacementCarOnly(): bool
    {
        return $this->rental_car_requested && !$this->towing_requested;
    }

    public function isTowingOnly(): bool
    {
        return $this->towing_requested && !$this->rental_car_requested;
    }

    public function requiresMaintenanceReport(): bool
    {
        return !$this->towing_requested && !$this->rental_car_requested;
    }
}
