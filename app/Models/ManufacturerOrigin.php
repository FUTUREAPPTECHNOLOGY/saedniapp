<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class ManufacturerOrigin extends Model
{
    use HasTranslations;

    public array $translatable = ['name'];

    protected $fillable = ['name'];

    public function brands(): HasMany
    {
        return $this->hasMany(CarBrand::class);
    }

    public function subscriptionPlanPrices(): HasMany
    {
        return $this->hasMany(SubscriptionPlanOriginPrice::class);
    }
}
