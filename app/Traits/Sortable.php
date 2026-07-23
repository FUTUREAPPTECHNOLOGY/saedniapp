<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait Sortable
{
    /**
     * Apply sorting from request parameters (?sort=field&direction=asc|desc).
     */
    public function scopeSort(Builder $query, ?string $sort = null, string $direction = 'asc'): Builder
    {
        $direction = in_array(strtolower($direction), ['asc', 'desc']) ? $direction : 'asc';
        $allowed = $this->sortable ?? [];

        if ($sort && in_array($sort, $allowed)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->orderBy($this->getKeyName(), 'desc');
        }

        return $query;
    }

    /**
     * Apply sorting from a request instance.
     */
    public function scopeSortFromRequest(Builder $query, Request $request): Builder
    {
        return $this->scopeSort(
            $query,
            $request->query('sort'),
            $request->query('direction', 'asc')
        );
    }
}
