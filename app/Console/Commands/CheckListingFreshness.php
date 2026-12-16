<?php

namespace App\Console\Commands;

use App\Services\ListingFreshness;
use Illuminate\Console\Command;

class CheckListingFreshness extends Command
{
    protected $signature = 'listings:check-freshness';
    protected $description = 'Flag stale listings for verification and hide very old ones';

    public function handle(ListingFreshness $freshness): int
    {
        $result = $freshness->sweep();

        $this->info("Flagged {$result['flagged']}, hidden {$result['hidden']}.");

        return self::SUCCESS;
    }
}