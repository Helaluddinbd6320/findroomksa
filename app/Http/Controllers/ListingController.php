<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Queries\PublicListingQuery;
use App\Services\ClickTracker;
use App\Support\Media;
use App\Support\Raw;
use App\Support\YouTube;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function show(Request $request, string $code): View
    {
        $listing = PublicListingQuery::detail(strtoupper($code));

        abort_if(! $listing, 404);

        $status = $listing->rawValue('status');
        abort_if($status === 'draft', 404);

        if (! in_array($status, ['available', 'reserved'], true)) {
            // No longer available: fill with other rooms if the area has none.
            $similar = PublicListingQuery::similarTo($listing, 6, false);

            return view('rooms.unavailable', compact('listing', 'similar'));
        }

        // Room page: the same area and its adjacent/nearby areas first.
        // Only when there are none, fall back to rooms elsewhere with a similar price and type.
        $similar = PublicListingQuery::similarTo($listing, 4);
        $similarKind = 'area';

        if ($similar->isEmpty()) {
            $similar = PublicListingQuery::similarByAttributes($listing, 4);
            $similarKind = 'attributes';
        }

        if ($status === 'available') {
            ClickTracker::record($listing->id, 'view', $request);
        }

        $photos = $listing->photos->concat($listing->flat?->photos ?? collect());
        $gallery = collect(['room' => 'Room', 'kitchen' => 'Kitchen', 'bathroom' => 'Bathroom', 'building' => 'Building'])
            ->map(fn ($label, $cat) => [
                'label' => $label,
                'photos' => $photos->filter(fn ($p) => Raw::of($p->category) === $cat)->values(),
            ]);

        $videos = $listing->videos->concat($listing->flat?->videos ?? collect())
            ->filter(function ($v) {
                $provider = Raw::of($v->provider);

                return is_string($provider)
                    && view()->exists('rooms.video.'.$provider)
                    && ($provider !== 'youtube' || YouTube::id($v->url));
            })
            ->values();

        $src = $request->query('src');
        $src = is_string($src) && preg_match('/^[A-Za-z0-9_-]{1,50}$/', $src) ? $src : null;

        $firstPhoto = $gallery['room']['photos']->first() ?? $photos->first();

        return view('rooms.show', [
            'listing' => $listing,
            'gallery' => $gallery,
            'videos' => $videos,
            'similar' => $similar,
            'similarKind' => $similarKind,
            'shareUrl' => route('listings.show', ['code' => $listing->code, 'src' => 'share']),
            'whatsappUrl' => route('listings.whatsapp', array_filter(['code' => $listing->code, 'src' => $src])),
            'ogImage' => Media::absolute($firstPhoto?->path),
        ]);
    }

    /** Tracked redirect to the site's WhatsApp number. */
    public function whatsapp(Request $request, string $code): RedirectResponse
    {
        $number = preg_replace('/\D+/', '', (string) config('site.whatsapp'));
        abort_if($number === '', 404);

        $listing = Listing::query()
            ->select(['id', 'code', 'area_id'])
            ->with('area:id,name')
            ->where('code', strtoupper($code))
            ->firstOrFail();

        ClickTracker::record($listing->id, 'whatsapp', $request);

        $text = "Hi! I am interested in room {$listing->code} ({$listing->area?->name}). Please share the details.";

        return redirect()->away("https://wa.me/{$number}?text=".rawurlencode($text));
    }
}