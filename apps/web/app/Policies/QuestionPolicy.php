<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;
use App\Support\Contributor;

/**
 * Kontributor (peran penyusun): membuat & mengubah soal yang belum terbit, hanya untuk MK yang disetujui (§4.5).
 * Admin: semuanya.
 */
class QuestionPolicy
{
    public function viewAny(User $u): bool { return $u->isAuthor(); }
    public function view(User $u, Question $q): bool { return $u->canContributeTo($q->course_id); }
    public function create(User $u): bool { return $u->isAdmin() || ($u->isAuthor() && $u->contributorCourses()->exists() && Contributor::hasAcceptedAgreement($u)); }
    public function update(User $u, Question $q): bool
    {
        return $u->isAdmin() || ($u->canContributeTo($q->course_id) && in_array($q->status, [Question::DRAFT, Question::REVIEW], true));
    }
    public function delete(User $u, Question $q): bool { return $u->isAdmin() || ($q->author_id === $u->id && $q->status === Question::DRAFT && $u->canContributeTo($q->course_id)); }
    public function deleteAny(User $u): bool { return $u->isAdmin(); }
}
