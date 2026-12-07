<?php

namespace App\Observers;

use App\Models\Question;
use App\Models\QuestionAudit;
use App\Support\Opportunities;
use App\Support\QuestionValidator;
use Illuminate\Auth\Access\AuthorizationException;

/** Audit log semua perubahan bank soal (PRD §4.3, §7) + status validasi struktur. */
class QuestionObserver
{
    private const IGNORE = ['updated_at', 'created_at', 'issues'];

    public function saving(Question $q): void
    {
        $user = auth()->user();
        if ($user && ! $user->isAdmin() && ! $user->canContributeTo($q->course_id)) {
            throw new AuthorizationException('Anda belum disetujui untuk menyusun soal mata kuliah ini.');
        }
        $issues = QuestionValidator::check($q);
        $q->issues = $issues ?: null;
    }

    public function created(Question $q): void
    {
        $this->log($q, QuestionAudit::$context['action'] ?? 'created', null, QuestionAudit::$context['note'] ?? null);
    }

    public function updated(Question $q): void
    {
        $changes = [];
        foreach ($q->getChanges() as $field => $new) {
            if (in_array($field, self::IGNORE, true)) {
                continue;
            }
            $old = $q->getOriginal($field);
            if ($field === 'body') {
                // Bandingkan per kunci body agar log menunjuk bagian yang benar-benar berubah.
                $o = (array) $old;
                $n = is_array($new) ? $new : (json_decode($new, true) ?? []);
                foreach (array_unique([...array_keys($o), ...array_keys($n)]) as $k) {
                    if (($o[$k] ?? null) != ($n[$k] ?? null)) {
                        $changes["body.$k"] = [$o[$k] ?? null, $n[$k] ?? null];
                    }
                }
                continue;
            }
            if ($old != $new) {
                $changes[$field] = [$old, $new];
            }
        }
        if (! $changes) {
            return;
        }
        if (($changes['status'][1] ?? null) === Question::PUBLISHED && $q->course) {
            Opportunities::notifyReady($q->course);
        }
        $onlyStatus = ! array_diff(array_keys($changes), ['status', 'reviewer_id', 'review_note']);
        $action = QuestionAudit::$context['action'] ?? ($onlyStatus ? 'status' : 'updated');
        $this->log($q, $action, $changes, QuestionAudit::$context['note'] ?? ($onlyStatus ? $q->review_note : null));
    }

    public function deleted(Question $q): void
    {
        $this->log($q, 'deleted', ['snapshot' => [$q->toSimulator() + ['status' => $q->status], null]]);
    }

    private function log(Question $q, string $action, ?array $changes, ?string $note = null): void
    {
        $user = auth()->user();
        QuestionAudit::create([
            'question_id' => $q->id, 'course_id' => $q->course_id, 'ext_id' => $q->ext_id,
            'user_id' => $user?->id, 'user_name' => $user?->name ?? 'sistem',
            'action' => $action, 'changes' => $changes, 'note' => $note ? mb_strimwidth($note, 0, 255) : null,
        ]);
    }
}
