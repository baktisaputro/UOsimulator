<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $u): bool { return $u->isAuthor(); }
    public function view(User $u, Course $c): bool { return $u->isAuthor(); }
    public function create(User $u): bool { return $u->isAdmin(); }
    public function update(User $u, Course $c): bool { return $u->isAdmin(); }
    public function delete(User $u, Course $c): bool { return $u->isAdmin() && ! $c->questions()->exists(); }
    public function deleteAny(User $u): bool { return false; }
}
