<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** v1: every panel user is an admin. Tighten per role later. */
abstract class AdminPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Model $record): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, Model $record): bool { return true; }
    public function delete(User $user, Model $record): bool { return true; }
    public function deleteAny(User $user): bool { return true; }
    public function reorder(User $user): bool { return true; }
}
