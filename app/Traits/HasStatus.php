<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait HasStatus
{
    /**
     * Scope for active records.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for inactive records.
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('status', 'inactive');
    }

    /**
     * Check if the model is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Toggle the active/inactive status.
     */
    public function toggleStatus(): bool
    {
        $this->status = $this->isActive() ? 'inactive' : 'active';
        return $this->save();
    }

    /**
     * Activate the model.
     */
    public function activate(): bool
    {
        $this->status = 'active';
        return $this->save();
    }

    /**
     * Deactivate the model.
     */
    public function deactivate(): bool
    {
        $this->status = 'inactive';
        return $this->save();
    }
}
