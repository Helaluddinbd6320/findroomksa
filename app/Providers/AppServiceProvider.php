<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Models\ListingReport;
use App\Observers\ListingReportObserver;
use App\Policies\ActivityPolicy;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ListingReport::observe(ListingReportObserver::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
    }
}
