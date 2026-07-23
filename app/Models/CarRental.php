<?php

namespace App\Models;

use App\Enums\RentalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CarRental extends Model
{
    protected $fillable = [
        'booking_id',
        'user_id',
        'replacement_car_id',
        'status',
        'started_at',
        'delivered_at',
        'returned_at',
        'daily_rate',
        'total_days',
        'total_amount',
        'paid_at',
        'delivery_notes',
        'return_notes',
    ];

    protected $casts = [
        'status'       => RentalStatus::class,
        'started_at'   => 'datetime',
        'delivered_at' => 'datetime',
        'returned_at'  => 'datetime',
        'daily_rate'   => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_at'      => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replacementCar(): BelongsTo
    {
        return $this->belongsTo(ReplacementCar::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function isPending(): bool
    {
        return $this->status === RentalStatus::PENDING;
    }

    public function isActive(): bool
    {
        return $this->status === RentalStatus::ACTIVE;
    }

    public function isReturnRequested(): bool
    {
        return $this->status === RentalStatus::RETURN_REQUESTED;
    }

    public function isReturned(): bool
    {
        return $this->status === RentalStatus::RETURNED;
    }
}
