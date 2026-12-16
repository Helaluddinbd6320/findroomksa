<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingReport;

class ListingFreshness
{
    /** @return array{hidden: int, flagged: int} */
    public function sweep(): array
    {
        $verifyBefore = now()->subDays((int) config('freshness.verify_after_days'));
        $hideBefore = now()->subDays((int) config('freshness.hide_after_days'));
        $hidden = 0;
        $flagged = 0;

        Listing::query()
            ->where('status', 'available')
            ->whereRaw('COALESCE(last_verified_at, created_at) < ?', [$hideBefore])
            ->chunkById(100, function ($listings) use (&$hidden) {
                foreach ($listings as $listing) {
                    $listing->status = 'hidden';
                    $listing->needs_verification = true;
                    $listing->save();
                    $hidden++;
                }
            });

        Listing::query()
            ->where('status', 'available')
            ->where('needs_verification', false)
            ->whereRaw('COALESCE(last_verified_at, created_at) < ?', [$verifyBefore])
            ->chunkById(100, function ($listings) use (&$flagged) {
                foreach ($listings as $listing) {
                    $listing->needs_verification = true;
                    $listing->save();
                    $flagged++;
                }
            });

        return ['hidden' => $hidden, 'flagged' => $flagged];
    }

    public function handleNewReport(ListingReport $report): void
    {
        $listing = $report->listing;

        if (! $listing) {
            return;
        }

        $distinctVisitors = ListingReport::query()
            ->where('listing_id', $listing->id)
            ->whereNull('handled_at')
            ->whereNotNull('ip_hash')
            ->where('created_at', '>=', now()->subHours((int) config('freshness.report_window_hours')))
            ->distinct()
            ->count('ip_hash');

        $listing->needs_verification = true;

        if ($distinctVisitors >= (int) config('freshness.report_hide_threshold')
            && $listing->getRawOriginal('status') === 'available') {
            $listing->status = 'hidden';
        }

        $listing->save();
    }

    /** Also used by the report "Dismiss" action. */
    public function markVerified(Listing $listing): void
    {
        $listing->last_verified_at = now();
        $listing->needs_verification = false;

        if ($listing->getRawOriginal('status') === 'hidden') {
            $listing->status = 'available';
        }

        $listing->save();
        $this->closeReports($listing);
    }

    public function markRented(Listing $listing): void
    {
        $listing->status = 'rented';
        $listing->needs_verification = false;
        $listing->save();
        $this->closeReports($listing);
    }

    private function closeReports(Listing $listing): void
    {
        ListingReport::query()
            ->where('listing_id', $listing->id)
            ->whereNull('handled_at')
            ->update(['handled_at' => now(), 'handled_by' => auth()->id()]);
    }
}