<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingMatch;
use App\Models\RoomRequest;
use App\Support\Val;
use Illuminate\Support\Facades\DB;

class MatchingService
{
    public function __construct(private MatchReasonWriter $reasons) {}

    /** New/available listing -> all open requests. Hard rules come from Listing::matching(). */
    public function matchListing(Listing $listing, bool $withAi = false): int
    {
        $this->reasons->reset();
        $count = 0;

        RoomRequest::open()->with('areas')->chunkById(200, function ($requests) use ($listing, $withAi, &$count) {
            foreach ($requests as $request) {
                $passes = Listing::matching($request->toCriteria())
                    ->whereKey($listing->getKey())
                    ->exists();

                if ($passes && $this->store($request, $listing, $withAi)) {
                    $count++;
                }
            }
        });

        return $count;
    }

    /** New/updated request -> available listings. */
    public function matchRequest(RoomRequest $request, bool $withAi = false): int
    {
        $this->reasons->reset();
        $request->loadMissing('areas');
        $count = 0;

        $listings = Listing::matching($request->toCriteria())
            ->with('area')
            ->limit((int) config('matching.max_matches_per_request'))
            ->get();

        foreach ($listings as $listing) {
            if ($this->store($request, $listing, $withAi)) {
                $count++;
            }
        }

        return $count;
    }

    private function store(RoomRequest $request, Listing $listing, bool $withAi): bool
    {
        $scored = $this->score($request, $listing);

        if ($scored === null) {
            return false;
        }

        $match = ListingMatch::firstOrNew([
            'request_id' => $request->getKey(),
            'listing_id' => $listing->getKey(),
        ]);

        $match->score = $scored['score'];
        $match->level = $scored['level'];

        if (blank($match->reason)) {
            $listing->loadMissing('area');
            $match->reason = $this->reasons->write($request, $listing, $scored, $withAi);
        }

        $match->save();

        return true;
    }

    /** @return array{score:int, level:string, factors:array}|null */
    public function score(RoomRequest $request, Listing $listing): ?array
    {
        $w = config('matching.weights');
        $relation = $this->relation($request, (int) $listing->area_id);

        $points = match ($relation) {
            'same' => $w['same_area'],
            'adjacent' => $w['adjacent_area'],
            'nearby' => $w['nearby_area'],
            default => null,
        };

        if ($points === null || ($relation !== 'same' && ! $request->include_nearby)) {
            return null;
        }

        if ((int) $listing->price > (int) $request->max_budget) {
            return null;
        }

        $score = $points + $w['budget'];

        $term = $request->term === null ? 'any' : ($request->term === Val::of($listing->term) ? 'match' : 'mismatch');
        $offer = $request->offer_type === null ? 'any' : ($request->offer_type === Val::of($listing->offer_type) ? 'match' : 'mismatch');

        if ($term !== 'mismatch') {
            $score += $w['term'];
        }

        if ($offer !== 'mismatch') {
            $score += $w['offer_type'];
        }

        $levels = config('matching.levels');

        $level = match (true) {
            $score >= $levels['strong'] => 'strong',
            $score >= $levels['good'] => 'good',
            $score >= $levels['possible'] => 'possible',
            default => null,
        };

        if ($level === null) {
            return null;
        }

        return [
            'score' => min($score, 100),
            'level' => $level,
            'factors' => ['relation' => $relation, 'budget' => true, 'term' => $term, 'offer_type' => $offer],
        ];
    }

    private function relation(RoomRequest $request, int $areaId): string
    {
        $ids = $request->areas->pluck('id');

        if ($ids->contains($areaId)) {
            return 'same';
        }

        $levels = DB::table('area_neighbors')
            ->where(fn ($q) => $q->whereIn('area_id', $ids)->where('neighbor_id', $areaId))
            ->orWhere(fn ($q) => $q->whereIn('neighbor_id', $ids)->where('area_id', $areaId))
            ->pluck('level');

        return $levels->contains('adjacent') ? 'adjacent' : ($levels->contains('nearby') ? 'nearby' : 'none');
    }

    /** Public/admin request intake: update the open request of the same WhatsApp number, else create. */
    public function intake(array $data, ?string $src = null): RoomRequest
    {
        $request = DB::transaction(function () use ($data, $src) {
            $whatsapp = \App\Support\Phone::normalize($data['whatsapp']);

            $request = RoomRequest::open()->where('whatsapp', $whatsapp)->latest('id')->first()
                ?? new RoomRequest(['whatsapp' => $whatsapp, 'status' => 'new']);

            $request->fill([
                'name' => $data['name'] ?? $request->name,
                'include_nearby' => (bool) ($data['include_nearby'] ?? false),
                'max_budget' => $data['max_budget'],
                'term' => $data['term'] ?? null,
                'offer_type' => $data['offer_type'] ?? null,
                'gender' => $data['gender'],
                'people_count' => $data['people_count'] ?? 1,
                'country_id' => $data['country_id'] ?? null,
                'move_in_date' => $data['move_in_date'] ?? null,
                'source' => $request->source ?? $src,
                'consent_at' => now(),
            ])->save();

            $request->areas()->sync($data['area_ids']);

            return $request;
        });

        // Public path: template reason only (visitor must not wait for the AI).
        $this->matchRequest($request->refresh(), withAi: false);

        return $request;
    }
}