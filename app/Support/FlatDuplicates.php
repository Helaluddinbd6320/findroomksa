<?php

namespace App\Support;

use App\Models\Flat;
use Illuminate\Database\Eloquent\Collection;

final class FlatDuplicates
{
    /**
     * Flats that look like the one being entered: same area + same label, or the same location link.
     */
    public static function similar(int|string|null $areaId, ?string $label, ?string $locationUrl, int|string|null $ignoreId = null): Collection
    {
        $label = trim((string) $label);
        $url = trim((string) $locationUrl);
        $hasLabelRule = filled($areaId) && $label !== '';

        if (! $hasLabelRule && $url === '') {
            return new Collection;
        }

        return Flat::query()
            ->with('area:id,name')
            ->when(filled($ignoreId), fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(function ($q) use ($hasLabelRule, $areaId, $label, $url) {
                if ($hasLabelRule) {
                    $q->orWhere(fn ($w) => $w->where('area_id', $areaId)->where('label', $label));
                }

                if ($url !== '') {
                    $q->orWhere('location_url', $url);
                }
            })
            ->limit(3)
            ->get();
    }
}