<?php

namespace App\Queries;

use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;

class NeedsVerification
{
    public static function apply(Builder $query): Builder
    {
        return $query
            ->where('needs_verification', true)
            ->whereNotIn('status', ['draft', 'rented']);
    }

    public static function query(): Builder
    {
        return static::apply(Listing::query());
    }
}