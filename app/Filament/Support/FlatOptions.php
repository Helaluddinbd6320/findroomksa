<?php

namespace App\Filament\Support;

use App\Models\Flat;
use App\Support\Phone;

final class FlatOptions
{
    /** Search results for the flat picker: [id => label]. Limited so thousands of flats stay fast. */
    public static function search(string $search, int|string|null $areaId = null, int $limit = 50): array
    {
        if (blank($areaId) && blank($search)) {
            return [];
        }

        return Flat::query()
            ->with(['area:id,name', 'contacts'])
            ->withCount('listings')
            ->when(filled($areaId), fn ($q) => $q->where('area_id', $areaId))
            ->when(filled($search), function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';

                $q->where(function ($q) use ($like) {
                    $q->where('label', 'like', $like)
                        ->orWhereHas('area', fn ($a) => $a->where('name', 'like', $like));
                });
            })
            ->orderBy('label')
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Flat $flat) => [$flat->getKey() => self::describe($flat)])
            ->all();
    }

    public static function label(mixed $id): ?string
    {
        if (blank($id)) {
            return null;
        }

        $flat = Flat::query()->with(['area:id,name', 'contacts'])->withCount('listings')->find($id);

        return $flat ? self::describe($flat) : null;
    }

    /** "Al Jaradiyah · Flat 3 · ****123 · 2 listings" (phone masked). */
    public static function describe(Flat $flat): string
    {
        $parts = [$flat->area?->name, $flat->label];

        $phone = $flat->contacts->first()?->phone;
        if (filled($phone)) {
            $parts[] = Phone::mask($phone);
        }

        $count = (int) ($flat->listings_count ?? 0);
        $parts[] = $count === 1 ? '1 listing' : "{$count} listings";

        return implode(' · ', array_filter($parts));
    }
}