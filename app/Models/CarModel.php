<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class CarModel extends Model
{
    use HasTranslations;

    public array $translatable = ['name'];

    protected $fillable = ['car_brand_id', 'name'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(CarBrand::class);
    }
}
