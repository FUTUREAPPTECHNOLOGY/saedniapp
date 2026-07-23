<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait Filterable
{
    /**
     * Apply key-value filters from an array.
     */
    public function scopeFilter(Builder $query, array $filters = []): Builder
    {
        foreach ($filters as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (method_exists($this, 'filterBy' . ucfirst($field))) {
                $this->{'filterBy' . ucfirst($field)}($query, $value);
                continue;
            }

            if (in_array($field, $this->filterable ?? [])) {
                $query->where($field, $value);
            }
        }

        return $query;
    }
}
