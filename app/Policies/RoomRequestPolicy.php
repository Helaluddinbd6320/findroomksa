<?php

namespace App\Policies;

use App\Models\RoomRequest;
use App\Models\User;

class RoomRequestPolicy
{
    public function viewAny(User $user): bool { return true; }

    public function view(User $user, RoomRequest $record): bool { return true; }

    public function create(User $user): bool { return true; }

    public function update(User $user, RoomRequest $record): bool { return true; }

    public function delete(User $user, RoomRequest $record): bool { return true; }

    public function deleteAny(User $user): bool { return true; }
}