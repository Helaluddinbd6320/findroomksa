<?php

namespace App\Services;

use App\Enums\NeighborLevel;
use App\Models\Area;
use App\Models\AreaNeighbor;
use Illuminate\Support\Facades\DB;

class NeighborComputer
{
    /**
     * Compute adjacent/nearby links from lat/lng (Haversine).
     * Manual links (is_manual = true) are never changed.
     *
     * @return array{saved: int, removed: int, skipped_manual: int}
     */
    public function compute(): array
    {
        $adjacentKm = (float) config('areas.adjacent_km');
        $nearbyKm = (float) config('areas.nearby_km');

        $areas = Area::query()
            ->where('is_active', true)
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->get(['id', 'lat', 'lng'])
            ->values();

        $links = AreaNeighbor::query()->get()
            ->keyBy(fn (AreaNeighbor $l): string => "{$l->area_id}:{$l->neighbor_id}");

        $stats = ['saved' => 0, 'removed' => 0, 'skipped_manual' => 0];

        DB::transaction(function () use ($areas, $links, $adjacentKm, $nearbyKm, &$stats): void {
            AreaNeighbor::withoutEvents(function () use ($areas, $links, $adjacentKm, $nearbyKm, &$stats): void {
                $count = $areas->count();

                for ($i = 0; $i < $count; $i++) {
                    for ($j = $i + 1; $j < $count; $j++) {
                        $a = $areas[$i];
                        $b = $areas[$j];
                        $key = "{$a->id}:{$b->id}";
                        $reverse = "{$b->id}:{$a->id}";

                        if ($links->get($key)?->is_manual || $links->get($reverse)?->is_manual) {
                            $stats['skipped_manual']++;
                            continue;
                        }

                        $km = self::distanceKm($a->lat, $a->lng, $b->lat, $b->lng);
                        $level = match (true) {
                            $km <= $adjacentKm => NeighborLevel::Adjacent,
                            $km <= $nearbyKm => NeighborLevel::Nearby,
                            default => null,
                        };

                        if ($level === null) {
                            if ($links->has($key) || $links->has($reverse)) {
                                AreaNeighbor::query()
                                    ->where(fn ($q) => $q->where('area_id', $a->id)->where('neighbor_id', $b->id))
                                    ->orWhere(fn ($q) => $q->where('area_id', $b->id)->where('neighbor_id', $a->id))
                                    ->delete();
                                $stats['removed']++;
                            }
                            continue;
                        }

                        foreach ([[$a->id, $b->id], [$b->id, $a->id]] as [$from, $to]) {
                            AreaNeighbor::query()->updateOrCreate(
                                ['area_id' => $from, 'neighbor_id' => $to],
                                ['level' => $level, 'is_manual' => false],
                            );
                        }
                        $stats['saved']++;
                    }
                }
            });
        });

        return $stats;
    }

    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $h = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1.0, sqrt($h)));
    }
}