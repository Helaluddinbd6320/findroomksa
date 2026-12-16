<?php

namespace App\Queries;

use App\Models\RoomRequest;
use Illuminate\Database\Eloquent\Builder;

class NeedsFollowUp
{
    public static function query(): Builder
    {
        $cutoff = now()->subDays((int) config('freshness.followup_after_days'));

        return RoomRequest::query()->where(function (Builder $q) use ($cutoff) {
            $q->where(fn (Builder $q) => $q
                    ->whereIn('status', ['new', 'link_sent'])
                    ->whereRaw('COALESCE(last_contacted_at, created_at) < ?', [$cutoff]))
              ->orWhere(fn (Builder $q) => $q
                    ->whereIn('status', ['new', 'link_sent', 'viewing'])
                    ->whereNotNull('follow_up_at')
                    ->where('follow_up_at', '<=', now()));
        });
    }
}