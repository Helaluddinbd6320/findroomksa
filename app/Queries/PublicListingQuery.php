<?php

namespace App\Queries;

use App\Models\Listing;
use App\Support\SearchCriteria;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Whitelisted public queries. Private columns (promotion_note, internal_notes,
 * broker_id, needs_verification, ...) are never selected here.
 */
final class PublicListingQuery
{
    private const COLUMNS = [
        'id', 'code', 'flat_id', 'room_id', 'area_id', 'title', 'offer_type', 'bedrooms',
        'beds_available', 'gender_policy', 'nationality_note', 'price', 'term', 'furnished',
        'bathroom_type', 'bathroom_shared_with', 'electricity_billing', 'electricity_amount',
        'water_billing', 'water_amount', 'deposit', 'available_from', 'status',
        'last_verified_at', 'promotion', 'promoted_from', 'promoted_until', 'created_at',
    ];

    private const PHOTO_COLUMNS = ['id', 'flat_id', 'listing_id', 'category', 'path', 'sort_order', 'caption'];

    private const VIDEO_COLUMNS = ['id', 'flat_id', 'listing_id', 'provider', 'url', 'sort_order'];

    /** Price window for "similar price" rooms (25% either side). */
    private const PRICE_TOLERANCE = 0.25;

    private static function base(): Builder
    {
        return Listing::query()->select(array_map(fn ($c) => "listings.$c", self::COLUMNS));
    }

    /** Listing cards: cover photo (room category), area, countries. */
    public static function available(): Builder
    {
        return self::base()
            ->where('listings.status', 'available')
            ->with([
                'area:id,name,slug',
                'countries:countries.id,countries.name',
                'photos' => fn ($q) => $q->select(self::PHOTO_COLUMNS)->where('category', 'room')->orderBy('sort_order')->orderBy('id'),
            ]);
    }

    public static function applyOrder(Builder $query, SearchCriteria $criteria): Builder
    {
        $now = now();
        $list = fn (array $ids) => implode(',', array_map('intval', $ids)) ?: 'NULL';

        return $query
            ->orderByRaw(
                "CASE WHEN listings.promotion IN ('featured','sponsored') AND listings.promoted_from <= ? AND listings.promoted_until >= ? THEN 0 ELSE 1 END",
                [$now, $now]
            )
            ->orderByRaw(
                'CASE WHEN listings.area_id IN ('.$list($criteria->idsByRelation('same')).') THEN 0'
                .' WHEN listings.area_id IN ('.$list($criteria->idsByRelation('adjacent')).') THEN 1'
                .' WHEN listings.area_id IN ('.$list($criteria->idsByRelation('nearby')).') THEN 2 ELSE 3 END'
            )
            ->orderByDesc('listings.created_at');
    }

    public static function detail(string $code): ?Listing
    {
        return self::base()
            ->where('listings.code', $code)
            ->with([
                'area:id,name,slug',
                'countries:countries.id,countries.name',
                'photos' => fn ($q) => $q->select(self::PHOTO_COLUMNS)->orderBy('sort_order')->orderBy('id'),
                'videos' => fn ($q) => $q->select(self::VIDEO_COLUMNS)->orderBy('sort_order')->orderBy('id'),
                'room:id,flat_id,label,beds_total',
                'flat:id,area_id,total_rooms,total_bathrooms,kitchen_shared_with',
                'flat.rooms' => fn ($q) => $q->select(['id', 'flat_id', 'label', 'beds_total', 'is_occupied'])->orderBy('id'),
                'flat.photos' => fn ($q) => $q->select(self::PHOTO_COLUMNS)->orderBy('sort_order')->orderBy('id'),
                'flat.videos' => fn ($q) => $q->select(self::VIDEO_COLUMNS)->orderBy('sort_order')->orderBy('id'),
            ])
            ->first();
    }

    /**
     * Other available rooms: same area first, then adjacent, then nearby areas.
     * With $localOnly = false, rooms from any other area fill the list last
     * (used on the "no longer available" page so it is never empty).
     * Each result gets a `proximity` value: same | adjacent | nearby | null.
     */
    public static function similarTo(Listing $listing, int $limit = 6, bool $localOnly = true): Collection
    {
        $levels = DB::table('area_neighbors')
            ->where('area_id', $listing->area_id)
            ->pluck('level', 'neighbor_id');

        $adjacent = $levels->filter(fn ($level) => $level === 'adjacent')->keys()->map(fn ($id) => (int) $id)->all();
        $nearby = $levels->filter(fn ($level) => $level === 'nearby')->keys()->map(fn ($id) => (int) $id)->all();
        $list = fn (array $ids) => implode(',', $ids) ?: 'NULL';

        $query = self::available()->where('listings.id', '!=', $listing->id);

        if ($localOnly) {
            $query->whereIn('listings.area_id', array_merge([(int) $listing->area_id], $adjacent, $nearby));
        }

        $items = $query
            ->orderByRaw(
                'CASE WHEN listings.area_id = ? THEN 0'
                .' WHEN listings.area_id IN ('.$list($adjacent).') THEN 1'
                .' WHEN listings.area_id IN ('.$list($nearby).') THEN 2 ELSE 3 END',
                [$listing->area_id]
            )
            ->orderByDesc('listings.created_at')
            ->limit($limit)
            ->get();

        foreach ($items as $item) {
            $item->proximity = match (true) {
                (int) $item->area_id === (int) $listing->area_id => 'same',
                in_array((int) $item->area_id, $adjacent, true) => 'adjacent',
                in_array((int) $item->area_id, $nearby, true) => 'nearby',
                default => null,
            };
        }

        return $items;
    }

    /**
     * Fallback for the room page when the area and its neighbours have no other rooms:
     * rooms in any area, same offered-as type, compatible "suitable for" rule and
     * compatible nationality rule. Rooms within the price window (25%) come first;
     * if there are fewer than $limit, the list is topped up with the closest-priced
     * rooms of the same type, so the section is never empty while other rooms exist.
     * Same term first, then closest price.
     */
    public static function similarByAttributes(Listing $listing, int $limit = 4): Collection
    {
        $price = (int) $listing->price;
        $min = (int) floor($price * (1 - self::PRICE_TOLERANCE));
        $max = (int) ceil($price * (1 + self::PRICE_TOLERANCE));

        $gender = $listing->rawValue('gender_policy');
        $term = $listing->rawValue('term');
        $countryIds = $listing->countries->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Shared filters (everything except the price window).
        $build = function () use ($listing, $gender, $countryIds): Builder {
            $query = self::available()
                ->where('listings.id', '!=', $listing->id)
                ->where('listings.offer_type', $listing->rawValue('offer_type'));

            // A male room matches male + any rooms, and so on. An "any" room has no gender filter.
            if ($gender && $gender !== 'any') {
                $query->whereIn('listings.gender_policy', [$gender, 'any']);
            }

            // If this room is limited to some nationalities, only show rooms open to any
            // nationality or to at least one of the same ones.
            if ($countryIds !== []) {
                $query->where(function (Builder $q) use ($countryIds) {
                    $q->whereDoesntHave('countries')
                        ->orWhereHas('countries', fn (Builder $c) => $c->whereIn('countries.id', $countryIds));
                });
            }

            return $query;
        };

        // CAST avoids "BIGINT UNSIGNED value is out of range" on MySQL (price is unsigned).
        $order = function (Builder $query) use ($term, $price): Builder {
            return $query
                ->orderByRaw('CASE WHEN listings.term = ? THEN 0 ELSE 1 END', [$term])
                ->orderByRaw('ABS(CAST(listings.price AS SIGNED) - ?)', [$price])
                ->orderByDesc('listings.created_at');
        };

        // 1) Rooms inside the price window.
        $items = $order($build()->whereBetween('listings.price', [$min, $max]))
            ->limit($limit)
            ->get();

        // 2) Top up with the closest-priced rooms of the same type.
        if ($items->count() < $limit) {
            $extra = $order($build()->whereNotIn('listings.id', $items->pluck('id')->all()))
                ->limit($limit - $items->count())
                ->get();

            $items = $items->concat($extra)->values();
        }

        foreach ($items as $item) {
            $item->proximity = null;
        }

        return $items;
    }
}