<?php

namespace App\Providers;

use App\Models\Listing;
use App\Services\MatchingService;
use App\Support\Val;
use Illuminate\Support\ServiceProvider;
use Throwable;

class MatchingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Listing::saved(function (Listing $listing) {
            $becameAvailable = Val::of($listing->status) === 'available'
                && ($listing->wasRecentlyCreated || $listing->wasChanged('status'));

            if (! $becameAvailable) {
                return;
            }

            // Run after the response, so Filament has already saved the listing_countries pivot.
            app()->terminating(function () use ($listing) {
                try {
                    app(MatchingService::class)->matchListing($listing, withAi: true);
                } catch (Throwable $e) {
                    report($e);
                }
            });
        });
    }
}