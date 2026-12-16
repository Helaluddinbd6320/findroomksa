<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class AreaProximity
{
    /**
     * @param  int[]  $areaIds
     * @return array<int, 'same'|'adjacent'|'nearby'>  area_id => relation
     */
    public static function map(array $areaIds, bool $includeNearby): array
    {
        $areaIds = array_map('intval', $areaIds);
        $map = array_fill_keys($areaIds, 'same');

        if (! $includeNearby || ! $areaIds) {
            return $map;
        }

        $rows = DB::table('area_neighbors')
            ->where(fn ($q) => $q->whereIn('area_id', $areaIds)->orWhereIn('neighbor_id', $areaIds))
            ->get(['area_id', 'neighbor_id', 'level']);

        $rank = ['adjacent' => 1, 'nearby' => 2];

        foreach ($rows as $row) {
            $other = in_array((int) $row->area_id, $areaIds, true) ? (int) $row->neighbor_id : (int) $row->area_id;

            if (($map[$other] ?? null) === 'same') {
                continue;
            }
            if (! isset($map[$other]) || $rank[$row->level] < $rank[$map[$other]]) {
                $map[$other] = $row->level;
            }
        }

        return $map;
    }
}