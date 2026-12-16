<?php

namespace App\Policies;

use App\Models\ListingReport;
use App\Models\User;

class ListingReportPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, ListingReport $report): bool { return true; }
    public function create(User $user): bool { return false; }
    public function update(User $user, ListingReport $report): bool { return true; }
    public function delete(User $user, ListingReport $report): bool { return false; }
}