<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class CarBrand extends Model
{
    use HasTranslations;

    public array $translatable = ['name'];

    protected $fillable = ['manufacturer_origin_id', 'name'];

    public function origin(): BelongsTo
    {
        return $this->belongsTo(ManufacturerOrigin::class);
    }

    public function models(): HasMany
    {
        return $this->hasMany(CarModel::class);
    }
}
