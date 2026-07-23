<?php

namespace App\Models;

use App\Enums\ReplacementCarStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReplacementCar extends Model
{
    protected $fillable = [
        'car_brand_id',
        'car_model_id',
        'brand_name',
        'model_name',
        'year',
        'plate_number',
        'vin',
        'color',
        'daily_rate',
        'status',
        'notes',
    ];

    protected $casts = [
        'daily_rate' => 'decimal:2',
        'status'     => ReplacementCarStatus::class,
    ];

    public function rentals(): HasMany
    {
        return $this->hasMany(CarRental::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(CarBrand::class, 'car_brand_id');
    }

    public function carModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'car_model_id');
    }

    public function isAvailable(): bool
    {
        return $this->status === ReplacementCarStatus::AVAILABLE;
    }

    public function displayName(): string
    {
        return trim("{$this->brand_name} {$this->model_name} {$this->year}");
    }
}
