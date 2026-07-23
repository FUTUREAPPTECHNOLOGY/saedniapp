<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait Searchable
{
    /**
     * Apply a search query across specified columns.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (!$term || empty($this->searchable ?? [])) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term): void {
            foreach ($this->searchable as $column) {
                // Support JSON/translatable columns
                if (str_contains($column, '->')) {
                    [$col, $key] = explode('->', $column, 2);
                    $q->orWhereJsonContains($col . '->' . $key, $term);
                } elseif (str_contains($column, '.')) {
                    [$relation, $col] = explode('.', $column, 2);
                    $q->orWhereHas($relation, fn($rq) => $rq->where($col, 'LIKE', "%{$term}%"));
                } else {
                    $q->orWhere($column, 'LIKE', "%{$term}%");
                }
            }
        });
    }

    /**
     * Search within JSON translatable columns for all locales.
     */
    public function scopeSearchTranslatable(Builder $query, string $column, ?string $term): Builder
    {
        if (!$term) {
            return $query;
        }

        $locales = config('locales.supported', ['ar', 'en']);

        return $query->where(function (Builder $q) use ($column, $term, $locales): void {
            foreach ($locales as $locale) {
                $q->orWhereRaw("JSON_EXTRACT({$column}, '$.{$locale}') LIKE ?", ["%{$term}%"]);
            }
        });
    }
}
