<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait HasSlug
{
    /**
     * Boot the HasSlug trait.
     */
    public static function bootHasSlug(): void
    {
        static::creating(function ($model): void {
            if (empty($model->{$model->getSlugColumn()})) {
                $model->{$model->getSlugColumn()} = $model->generateUniqueSlug(
                    $model->{$model->getSlugSourceColumn()}
                );
            }
        });

        static::updating(function ($model): void {
            if ($model->isDirty($model->getSlugSourceColumn())) {
                $model->{$model->getSlugColumn()} = $model->generateUniqueSlug(
                    $model->{$model->getSlugSourceColumn()}
                );
            }
        });
    }

    /**
     * Get the slug column name.
     */
    public function getSlugColumn(): string
    {
        return $this->slugColumn ?? 'slug';
    }

    /**
     * Get the source column for slug generation.
     */
    public function getSlugSourceColumn(): string
    {
        return $this->slugSource ?? 'name';
    }

    /**
     * Generate a unique slug.
     */
    protected function generateUniqueSlug(string $value): string
    {
        $slug = Str::slug($value);
        $original = $slug;
        $count = 1;

        while (static::where($this->getSlugColumn(), $slug)
            ->when($this->exists, fn($q) => $q->where($this->getKeyName(), '!=', $this->getKey()))
            ->exists()) {
            $slug = $original . '-' . $count++;
        }

        return $slug;
    }
}
