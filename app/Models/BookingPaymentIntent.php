<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BookingPaymentIntent extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'user_subscription_id',
        'scheduled_date',
        'scheduled_time',
        'time_period',
        'notes',
        'towing_requested',
        'towing_cost',
        'rental_car_requested',
        'pickup_location',
        'status',
        'expires_at',
        'paid_at',
        'booking_id',
    ];

    protected $casts = [
        'scheduled_date'       => 'date',
        'towing_requested'     => 'boolean',
        'towing_cost'          => 'decimal:2',
        'rental_car_requested' => 'boolean',
        'expires_at'           => 'datetime',
        'paid_at'              => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(UserSubscription::class, 'user_subscription_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}
