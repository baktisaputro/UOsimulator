<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $u): bool { return $u->isAdmin(); }
    public function view(User $u, User $t): bool { return $u->isAdmin(); }
    public function create(User $u): bool { return $u->isAdmin(); }
    public function update(User $u, User $t): bool { return $u->isAdmin(); }
    public function delete(User $u, User $t): bool { return $u->isAdmin() && $u->id !== $t->id; }
    public function deleteAny(User $u): bool { return false; }
}
