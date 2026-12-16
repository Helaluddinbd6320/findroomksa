<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Country;
use App\Models\Listing;
use App\Queries\PublicListingQuery;
use App\Support\Labels;
use App\Support\SearchCriteria;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $criteria = SearchCriteria::fromRequest($request);

        $query = PublicListingQuery::available()->matching($criteria);
        PublicListingQuery::applyOrder($query, $criteria);

        $listings = $query->paginate(config('site.per_page'))->withQueryString();
        $listings->getCollection()->each(
            fn ($l) => $l->setAttribute('proximity', $criteria->relationFor((int) $l->area_id))
        );

        $nearbyIds = $criteria->idsByRelation('adjacent', 'nearby');
        $nearbyCount = $nearbyIds
            ? Listing::query()->matching($criteria)->whereIn('listings.area_id', $nearbyIds)->count()
            : 0;

        $areas = Area::query()->whereIn('id', $criteria->areaIds)->orderBy('name')->pluck('name');

        $chips = $areas->all();
        if ($criteria->areaIds && $criteria->includeNearby) {
            $chips[] = 'Nearby areas included';
        }
        if ($criteria->maxBudget) {
            $chips[] = 'Up to '.number_format($criteria->maxBudget).' SAR';
        }
        if ($criteria->term) {
            $chips[] = Labels::TERM[$criteria->term];
        }
        if ($criteria->offerType) {
            $chips[] = Labels::OFFER[$criteria->offerType];
        }
        if ($criteria->gender) {
            $chips[] = Labels::GENDER[$criteria->gender];
        }
        if ($criteria->countryId) {
            $chips[] = Country::query()->whereKey($criteria->countryId)->value('name');
        }

        $title = match (true) {
            $areas->count() === 1 => 'Rooms in '.$areas->first(),
            $areas->count() > 1 => 'Rooms in '.$areas->join(', ', ' and '),
            default => 'Rooms in Riyadh',
        };

        return view('rooms.index', [
            'criteria' => $criteria,
            'listings' => $listings,
            'nearbyCount' => $nearbyCount,
            'chips' => array_filter($chips),
            'title' => $title,
        ]);
    }
}