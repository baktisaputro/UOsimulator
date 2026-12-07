<?php

namespace App\Support;

use App\Models\PointEntry;
use App\Models\PointRule;
use App\Models\Question;
use App\Models\QuestionAudit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Poin kontribusi (PRD §4.6). Poin hanya timbul dari soal kontributor yang diterbitkan admin, tidak pernah dari
 * aktivitas ekstensi. Buku besar hanya ditambah: pembatalan = baris negatif.
 */
class Points
{
    /** Saldo bersih poin terkait satu soal (terbit dikurangi ditarik). */
    public static function netFor(Question $q): int
    {
        return (int) PointEntry::where('question_id', $q->id)->whereIn('reason', ['soal_terbit', 'soal_ditarik'])->sum('delta');
    }

    /** Dipanggil saat soal berubah menjadi terbit. Mengembalikan baris yang dibuat, atau null bila tidak berhak poin. */
    public static function onPublished(Question $q): ?PointEntry
    {
        $author = $q->author_id ? User::find($q->author_id) : null;
        if (! $author || $author->role !== 'penyusun') {
            return null; // hanya kontributor; soal admin/sistem tidak berpoin
        }
        if ($q->reviewer_id && $q->reviewer_id === $author->id) {
            return null; // tidak ada poin atas review diri sendiri
        }
        if (! $q->isValid() || self::netFor($q) > 0) {
            return null; // belum valid, atau sudah pernah diberi poin dan belum dibatalkan
        }
        if (self::isDuplicate($q)) {
            return null;
        }

        return DB::transaction(function () use ($q, $author) {
            // kunci baris pengguna agar dua penerbitan bersamaan tidak melampaui batas
            User::whereKey($author->id)->lockForUpdate()->first();
            $points = PointRule::value('soal_terbit', $q->type);
            $room = min(
                PointRule::value('batas_harian', null, PHP_INT_MAX) - self::earnedSince($author, now()->startOfDay()),
                PointRule::value('batas_mingguan', null, PHP_INT_MAX) - self::earnedSince($author, now()->startOfWeek()),
            );
            $award = max(0, min($points, $room));
            if ($award <= 0) {
                return null;
            }

            return PointEntry::create([
                'user_id' => $author->id, 'delta' => $award, 'reason' => 'soal_terbit', 'question_id' => $q->id,
                'available_at' => now()->addDays(PointRule::value('tunda_hari', null, 14)),
                'note' => $award < $points ? "Dibatasi batas poin ($award dari $points)" : null,
            ]);
        });
    }

    /** Dipanggil saat soal terbit keluar dari simulator (ditarik, dikembalikan ke draf, atau dihapus). */
    public static function onUnpublished(Question $q, string $note): ?PointEntry
    {
        $net = self::netFor($q);
        if ($net <= 0) {
            return null;
        }
        $earned = PointEntry::where('question_id', $q->id)->where('reason', 'soal_terbit')->latest('id')->first();
        // Bila poin awal masih tertunda, pembatalan ikut tertunda pada waktu yang sama sehingga saldo tersedia tidak berubah.
        $at = $earned && $earned->available_at->isFuture() ? $earned->available_at : now();

        return PointEntry::create([
            'user_id' => $earned?->user_id ?? $q->author_id, 'delta' => -$net, 'reason' => 'soal_ditarik',
            'question_id' => $q->id, 'available_at' => $at, 'note' => mb_strimwidth($note, 0, 255),
        ]);
    }

    /** Penyesuaian manual admin: alasan wajib, langsung tersedia, tercatat di audit log. */
    public static function adjust(User $user, int $delta, string $note, User $by): PointEntry
    {
        abort_if(trim($note) === '' || $delta === 0, 422);

        return DB::transaction(function () use ($user, $delta, $note, $by) {
            $e = PointEntry::create([
                'user_id' => $user->id, 'delta' => $delta, 'reason' => 'penyesuaian_admin',
                'available_at' => now(), 'created_by' => $by->id, 'note' => mb_strimwidth($note, 0, 255),
            ]);
            QuestionAudit::create([
                'user_id' => $by->id, 'user_name' => $by->name, 'action' => 'poin',
                'changes' => ['poin' => [null, $delta], 'kontributor' => [null, "{$user->name} <{$user->email}>"]],
                'note' => mb_strimwidth($note, 0, 255),
            ]);

            return $e;
        });
    }

    /** Teks soal sama persis dengan soal lain di MK yang sama → tidak berpoin. */
    public static function isDuplicate(Question $q): bool
    {
        $key = self::textKey($q);
        if ($key === '') {
            return false;
        }

        // hanya soal yang lebih dulu dibuat (ID lebih kecil) yang dianggap asli
        return Question::where('course_id', $q->course_id)->where('id', '<', $q->id)->get(['id', 'body', 'type'])
            ->contains(fn ($o) => self::textKey($o) === $key);
    }

    private static function textKey(Question $q): string
    {
        $b = $q->body ?? [];
        $t = trim(implode(' | ', array_filter([$b['q'] ?? null, $b['stmt'] ?? null, $b['reason'] ?? null], 'is_string')));

        return mb_strtolower(preg_replace('/\s+/u', ' ', $t));
    }

    private static function earnedSince(User $u, Carbon $from): int
    {
        return (int) PointEntry::where('user_id', $u->id)->whereIn('reason', ['soal_terbit', 'bonus_kualitas'])
            ->where('created_at', '>=', $from)->sum('delta');
    }

    /** @return array{available:int, pending:int} */
    public static function balance(User $u): array
    {
        $row = PointEntry::where('user_id', $u->id)
            ->selectRaw('COALESCE(SUM(CASE WHEN available_at <= ? THEN delta ELSE 0 END),0) AS a, COALESCE(SUM(CASE WHEN available_at > ? THEN delta ELSE 0 END),0) AS p', [now(), now()])
            ->first();

        return ['available' => (int) $row->a, 'pending' => (int) $row->p];
    }
}
