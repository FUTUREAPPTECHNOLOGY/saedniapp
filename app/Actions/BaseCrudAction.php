<?php

namespace App\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;

abstract class BaseCrudAction
{
    /**
     * Return the model class for this action.
     */
    abstract protected function model(): string;

    /**
     * Get a new query builder for the model.
     */
    protected function query(): Builder
    {
        return ($this->model())::query();
    }

    /**
     * Get a paginated list with optional filters, search, and sort.
     */
    public function list(array $filters = [], ?string $search = null, ?string $sort = null, string $direction = 'desc', int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->query();

        $query = $this->applyFilters($query, $filters);

        if ($search) {
            $query = $this->applySearch($query, $search);
        }

        $query = $this->applySorting($query, $sort, $direction);

        return $query->paginate($perPage);
    }

    /**
     * Find a model by its primary key.
     */
    public function find(int|string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    /**
     * Create a new model instance.
     */
    public function create(array $data): Model
    {
        return ($this->model())::create($data);
    }

    /**
     * Update an existing model.
     */
    public function update(Model $model, array $data): Model
    {
        $model->update($data);
        return $model->fresh();
    }

    /**
     * Delete a model.
     */
    public function delete(Model $model): bool
    {
        return $model->delete();
    }

    /**
     * Apply custom filters to the query.
     * Override in child classes.
     */
    protected function applyFilters(Builder $query, array $filters): Builder
    {
        foreach ($filters as $field => $value) {
            if ($value !== null && $value !== '') {
                $query->where($field, $value);
            }
        }
        return $query;
    }

    /**
     * Apply search to the query.
     * Override in child classes.
     */
    protected function applySearch(Builder $query, string $search): Builder
    {
        return $query;
    }

    /**
     * Apply sorting to the query.
     * Override in child classes.
     */
    protected function applySorting(Builder $query, ?string $sort, string $direction): Builder
    {
        if ($sort) {
            $query->orderBy($sort, $direction);
        } else {
            $query->latest();
        }
        return $query;
    }
}
