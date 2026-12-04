<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

/** Penyusun: membuat & mengubah soal yang belum terbit. Admin: semuanya. */
class QuestionPolicy
{
    public function viewAny(User $u): bool { return $u->isAuthor(); }
    public function view(User $u, Question $q): bool { return $u->isAuthor(); }
    public function create(User $u): bool { return $u->isAuthor(); }
    public function update(User $u, Question $q): bool { return $u->isAdmin() || ($u->isAuthor() && $q->status !== Question::PUBLISHED); }
    public function delete(User $u, Question $q): bool { return $u->isAdmin() || ($q->author_id === $u->id && $q->status === Question::DRAFT); }
    public function deleteAny(User $u): bool { return $u->isAdmin(); }
}
