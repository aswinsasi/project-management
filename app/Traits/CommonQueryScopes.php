<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

/**
 * CommonQueryScopes Trait
 *
 * Provides reusable query scopes that can be applied to any model
 * that uses this trait. Keeps controller code clean by moving
 * common filtering logic into the model layer.
 *
 * Usage in controllers:
 *   Task::filterByStatus('pending')->searchByTitle('design')->get();
 *   Project::searchByTitle('website')->get();
 */
trait CommonQueryScopes
{
    /**
     * Filter records by a status field.
     *
     * Scope: WHERE status = $status
     * Only applies to models that have a 'status' column (e.g., Task).
     */
    public function scopeFilterByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Search records by title using a LIKE query.
     *
     * Scope: WHERE title LIKE '%keyword%'
     * Works on any model with a 'title' column (Project, Task).
     */
    public function scopeSearchByTitle(Builder $query, string $search): Builder
    {
        return $query->where('title', 'LIKE', "%{$search}%");
    }
}
