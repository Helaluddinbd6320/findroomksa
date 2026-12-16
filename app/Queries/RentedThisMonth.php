<?php

namespace App\Queries;

use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

class RentedThisMonth
{
    /** Listings that are rented right now and were marked as rented since the start of this month. */
    public static function apply(Builder $query): Builder
    {
        return $query
            ->where('status', 'rented')
            ->whereIn('id', Activity::query()
                ->where('subject_type', (new Listing)->getMorphClass())
                ->where('event', 'updated')
                ->where('attribute_changes->attributes->status', 'rented')
                ->where('created_at', '>=', now()->startOfMonth())
                ->select('subject_id'));
    }

    public static function query(): Builder
    {
        return static::apply(Listing::query());
    }
}