<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingReport;
use App\Support\Labels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ListingReportController extends Controller
{
    public function store(Request $request, string $code): RedirectResponse
    {
        $listing = Listing::query()->where('code', strtoupper($code))->firstOrFail();

        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(Labels::REPORT_REASONS))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $hash = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));

        $alreadyReported = ListingReport::query()
            ->where('listing_id', $listing->id)
            ->where('ip_hash', $hash)
            ->where('created_at', '>=', now()->subDay())
            ->exists();

        // Same visitor within 24h: answer exactly the same, store nothing.
        if (! $alreadyReported) {
            ListingReport::create([
                'listing_id' => $listing->id,
                'reason' => $data['reason'],
                'note' => $data['note'] ?? null,
                'ip_hash' => $hash,
            ]);

            $listing->needs_verification = true;

            $distinct = ListingReport::query()
                ->where('listing_id', $listing->id)
                ->where('created_at', '>=', now()->subHours(config('site.reports.hide_hours')))
                ->whereNotNull('ip_hash')
                ->distinct()
                ->count('ip_hash');

            if ($listing->rawValue('status') === 'available' && $distinct >= config('site.reports.hide_threshold')) {
                $listing->status = 'hidden'; // until an admin verifies it (section 7)
            }

            $listing->save();
        }

        return back()->with('report_sent', true);
    }
}