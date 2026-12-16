<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingMatch;
use App\Support\AuditLog;
use App\Support\WhatsappLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SendMatchLinkController extends Controller
{
    public function __invoke(ListingMatch $listingMatch): RedirectResponse
    {
        Gate::authorize('update', $listingMatch); // guests are denied here

        abort_unless(
            Listing::query()->whereKey($listingMatch->listing_id)->where('status', 'available')->exists(),
            410,
            'Listing is no longer available.'
        );

        $listingMatch->loadMissing(['listing.area', 'request']);
        $url = WhatsappLink::url($listingMatch);

        DB::transaction(function () use ($listingMatch) {
            $listingMatch->update(['sent_at' => now(), 'sent_by' => auth()->id()]);

            $request = $listingMatch->request;
            $request->last_contacted_at = now();

            if ($request->status === 'new') { // never downgrade viewing/rented
                $request->status = 'link_sent';
            }

            $request->save();
        });

        AuditLog::record('link_sent', $listingMatch, [
            'request_id' => $listingMatch->request_id,
            'listing_code' => $listingMatch->listing->code,
        ]);

        return redirect()->away($url);
    }
}