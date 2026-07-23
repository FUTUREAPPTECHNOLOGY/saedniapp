<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait HasUuid
{
    /**
     * Boot the HasUuid trait.
     */
    public static function bootHasUuid(): void
    {
        static::creating(function ($model): void {
            if (empty($model->{$model->getUuidColumn()})) {
                $model->{$model->getUuidColumn()} = Str::uuid()->toString();
            }
        });
    }

    /**
     * Get the UUID column name.
     */
    public function getUuidColumn(): string
    {
        return $this->uuidColumn ?? 'uuid';
    }
}
