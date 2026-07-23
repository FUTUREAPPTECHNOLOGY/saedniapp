<?php

namespace App\Models;

use App\Enums\PlanType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class SubscriptionPlan extends Model
{
    use HasFactory;
    use HasTranslations;

    public array $translatable = ['name'];

    protected $fillable = [
        'type',
        'name',
        'towing_price',
        'rental_car_price',
        'inspection_fee',
        'is_active',
        'image_ar',
        'image_en',
    ];

    protected $casts = [
        'type'             => PlanType::class,
        'towing_price'     => 'decimal:2',
        'rental_car_price' => 'decimal:2',
        'inspection_fee'   => 'decimal:2',
        'is_active'        => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function originPrices(): HasMany
    {
        return $this->hasMany(SubscriptionPlanOriginPrice::class);
    }

}
