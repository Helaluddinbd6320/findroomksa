<?php

namespace App\Policies;

use App\Models\ListingMatch;
use App\Models\User;

class ListingMatchPolicy
{
    public function viewAny(User $user): bool { return true; }

    public function view(User $user, ListingMatch $record): bool { return true; }

    public function create(User $user): bool { return false; }

    public function update(User $user, ListingMatch $record): bool { return true; }

    public function delete(User $user, ListingMatch $record): bool { return false; }

    public function deleteAny(User $user): bool { return false; }
}