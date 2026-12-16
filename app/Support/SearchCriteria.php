<?php

namespace App\Support;

use App\Models\Area;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class SearchCriteria
{
    /** @var array<int, string> area_id => same|adjacent|nearby */
    public array $proximity;

    /**
     * @param  int[]  $areaIds
     * @param  bool  $strict  true: term and offer type are filters (search page). false: they are only score factors (matching).
     */
    public function __construct(
        public array $areaIds = [],
        public bool $includeNearby = false,
        public ?int $maxBudget = null,
        public ?string $term = null,
        public ?string $offerType = null,
        public ?string $gender = null,
        public ?int $countryId = null,
        public int $peopleCount = 1,
        public bool $strict = true,
    ) {
        $this->proximity = AreaProximity::map($areaIds, $includeNearby);
    }

    public static function fromRequest(Request $request): self
    {
        $slugs = array_slice(array_values(array_filter((array) $request->input('area', []), 'is_string')), 0, 10);

        $areaIds = $slugs
            ? Area::query()->where('is_active', true)->whereIn('slug', $slugs)->pluck('id')->map(fn ($i) => (int) $i)->all()
            : [];

        $max = (int) $request->input('max');

        $countryId = null;
        $countrySlug = $request->input('country');
        if (is_string($countrySlug) && $countrySlug !== '') {
            $countryId = Country::query()->where('is_active', true)->get(['id', 'name'])
                ->first(fn ($c) => Str::slug($c->name) === $countrySlug)?->id;
        }

        return new self(
            areaIds: $areaIds,
            includeNearby: $request->boolean('nearby'),
            maxBudget: $max > 0 ? min($max, 1_000_000) : null,
            term: self::pick($request->input('term'), Labels::TERM),
            offerType: self::pick($request->input('offer'), Labels::OFFER),
            gender: self::pick($request->input('for'), ['male' => 1, 'female' => 1, 'family' => 1]),
            countryId: $countryId ? (int) $countryId : null,
        );
    }

    /** @return int[] */
    public function searchAreaIds(): array
    {
        return array_keys($this->proximity);
    }

    /** @return int[] */
    public function idsByRelation(string ...$relations): array
    {
        return array_keys(array_filter($this->proximity, fn ($r) => in_array($r, $relations, true)));
    }

    public function relationFor(int $areaId): string
    {
        return $this->proximity[$areaId] ?? 'same';
    }

    private static function pick(mixed $value, array $allowed): ?string
    {
        return is_string($value) && array_key_exists($value, $allowed) ? $value : null;
    }
}