<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait CommonQueryScopes
{
    /**
     * Filter by date range
     *
     * @param Builder $query
     * @param string|null $from
     * @param string|null $to
     * @return Builder
     */
    public function scopeFilterByDate(Builder $query, ?string $from = null, ?string $to = null): Builder
    {
        if ($from) {
            $query->where('date', '>=', $from);
        }

        if ($to) {
            $query->where('date', '<=', $to);
        }

        return $query;
    }

    /**
     * Search by title
     *
     * @param Builder $query
     * @param string|null $search
     * @return Builder
     */
    public function scopeSearchByTitle(Builder $query, ?string $search = null): Builder
    {
        if ($search) {
            $query->where('title', 'like', "%{$search}%");
        }

        return $query;
    }
}