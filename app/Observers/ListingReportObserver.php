<?php

namespace App\Observers;

use App\Models\ListingReport;
use App\Services\ListingFreshness;

class ListingReportObserver
{
    public function created(ListingReport $report): void
    {
        app(ListingFreshness::class)->handleNewReport($report);
    }
}