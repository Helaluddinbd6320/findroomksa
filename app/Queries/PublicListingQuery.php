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

    /** "Similar price" window: 25% either side, but never narrower than the minimum margin. */
    private const PRICE_TOLERANCE = 0.25;

    /** Minimum margin in SAR, so cheap rooms still get a useful window (250 SAR -> 150..350). */
    private const PRICE_MIN_MARGIN = 100;

    /** Related rooms normally cost at most this multiple of the viewed room. Cheaper rooms are always welcome. */
    private const PRICE_MAX_RATIO = 2.0;

    /** If fewer related rooms are found, the price cap is lifted to fill up to this number. */
    private const RELATED_MIN = 3;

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
     * Related rooms for the room page, in one ranked list:
     *   1. similar price, same area
     *   2. similar price, adjacent area, then nearby area, then any other area
     *   3. price outside the window, other conditions still match
     *      (same area first, then adjacent, nearby, other; closest price first)
     * Hard conditions apply in every step: same offered-as type, compatible
     * "suitable for" rule and compatible nationality rule. Normally the price
     * is also capped at PRICE_MAX_RATIO times this room's price (cheaper is always fine).
     * If that leaves fewer than RELATED_MIN rooms, the cap is lifted and the list is
     * filled with the closest-priced remaining rooms, so the section never looks empty.
     *
     * Each result gets:
     *   proximity       same | adjacent | nearby | null (other area)
     *   price_relation  similar | lower | higher (compared with this room)
     * The room card uses these two values to show why the room is suggested.
     */
    public static function related(Listing $listing, int $limit = 6): Collection
    {
        $price = (int) $listing->price;
        $margin = max((int) ceil($price * self::PRICE_TOLERANCE), self::PRICE_MIN_MARGIN);
        $min = max(0, $price - $margin);
        $max = $price + $margin;
        $cap = (int) ceil($price * self::PRICE_MAX_RATIO);

        $gender = $listing->rawValue('gender_policy');
        $term = $listing->rawValue('term');
        $countryIds = $listing->countries->pluck('id')->map(fn ($id) => (int) $id)->all();

        $levels = DB::table('area_neighbors')
            ->where('area_id', $listing->area_id)
            ->pluck('level', 'neighbor_id');

        $adjacent = $levels->filter(fn ($level) => $level === 'adjacent')->keys()->map(fn ($id) => (int) $id)->all();
        $nearby = $levels->filter(fn ($level) => $level === 'nearby')->keys()->map(fn ($id) => (int) $id)->all();
        $list = fn (array $ids) => implode(',', $ids) ?: 'NULL';

        // Hard conditions, shared by both passes. $capped adds the upper price limit.
        $build = function (bool $capped) use ($listing, $gender, $countryIds, $cap): Builder {
            $query = self::available()
                ->where('listings.id', '!=', $listing->id)
                ->where('listings.offer_type', $listing->rawValue('offer_type'));

            if ($capped) {
                $query->where('listings.price', '<=', $cap);
            }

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

        $order = function (Builder $query) use ($min, $max, $listing, $adjacent, $nearby, $list, $term, $price): Builder {
            return $query
                // similar price first
                ->orderByRaw('CASE WHEN listings.price BETWEEN ? AND ? THEN 0 ELSE 1 END', [$min, $max])
                // then area: same, adjacent, nearby, other
                ->orderByRaw(
                    'CASE WHEN listings.area_id = ? THEN 0'
                    .' WHEN listings.area_id IN ('.$list($adjacent).') THEN 1'
                    .' WHEN listings.area_id IN ('.$list($nearby).') THEN 2 ELSE 3 END',
                    [$listing->area_id]
                )
                // then same term, closest price, newest
                ->orderByRaw('CASE WHEN listings.term = ? THEN 0 ELSE 1 END', [$term])
                // CAST avoids "BIGINT UNSIGNED value is out of range" on MySQL (price is unsigned).
                ->orderByRaw('ABS(CAST(listings.price AS SIGNED) - ?)', [$price])
                ->orderByDesc('listings.created_at');
        };

        // 1) Rooms within the normal price cap.
        $items = $order($build(true))->limit($limit)->get();

        // 2) Too few: lift the cap and fill with the closest-priced remaining rooms.
        $minimum = min(self::RELATED_MIN, $limit);
        if ($items->count() < $minimum) {
            $extra = $order($build(false)->whereNotIn('listings.id', $items->pluck('id')->all()))
                ->limit($minimum - $items->count())
                ->get();

            $items = $items->concat($extra)->values();
        }

        foreach ($items as $item) {
            $itemPrice = (int) $item->price;

            $item->proximity = match (true) {
                (int) $item->area_id === (int) $listing->area_id => 'same',
                in_array((int) $item->area_id, $adjacent, true) => 'adjacent',
                in_array((int) $item->area_id, $nearby, true) => 'nearby',
                default => null,
            };

            $item->setAttribute('price_relation', match (true) {
                $itemPrice < $min => 'lower',
                $itemPrice > $max => 'higher',
                default => 'similar',
            });
        }

        return $items;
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
     * Older fallback (kept for callers that still use it): rooms in any area with a
     * similar price, same type, compatible gender and nationality rules, topped up
     * with the closest-priced rooms of the same type.
     */
    public static function similarByAttributes(Listing $listing, int $limit = 4): Collection
    {
        $price = (int) $listing->price;
        $margin = max((int) ceil($price * self::PRICE_TOLERANCE), self::PRICE_MIN_MARGIN);
        $min = max(0, $price - $margin);
        $max = $price + $margin;

        $gender = $listing->rawValue('gender_policy');
        $term = $listing->rawValue('term');
        $countryIds = $listing->countries->pluck('id')->map(fn ($id) => (int) $id)->all();

        $build = function () use ($listing, $gender, $countryIds): Builder {
            $query = self::available()
                ->where('listings.id', '!=', $listing->id)
                ->where('listings.offer_type', $listing->rawValue('offer_type'));

            if ($gender && $gender !== 'any') {
                $query->whereIn('listings.gender_policy', [$gender, 'any']);
            }

            if ($countryIds !== []) {
                $query->where(function (Builder $q) use ($countryIds) {
                    $q->whereDoesntHave('countries')
                        ->orWhereHas('countries', fn (Builder $c) => $c->whereIn('countries.id', $countryIds));
                });
            }

            return $query;
        };

        $order = function (Builder $query) use ($term, $price): Builder {
            return $query
                ->orderByRaw('CASE WHEN listings.term = ? THEN 0 ELSE 1 END', [$term])
                ->orderByRaw('ABS(CAST(listings.price AS SIGNED) - ?)', [$price])
                ->orderByDesc('listings.created_at');
        };

        $items = $order($build()->whereBetween('listings.price', [$min, $max]))
            ->limit($limit)
            ->get();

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