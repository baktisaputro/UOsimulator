<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Urutan rekomendasi MK (PRD §4.4). Profil hanya mengurutkan, tidak membatasi akses.
 *
 * Tingkat: 1 sedang diambil · 2 prodi, semester pengguna · 3 prodi, semester ±1 · 4 MK umum lintas prodi · 5 sisanya.
 * Tanpa semester: tingkat 2–3 dilewati dan MK prodi diurutkan menurut semester sarannya (masuk tingkat "prodi").
 */
class Recommender
{
    public const LABELS = [
        'taking' => 'Sedang Anda ambil',
        'semester' => 'Program studi Anda · semester ini',
        'near' => 'Program studi Anda · semester sekitar',
        'program' => 'Program studi Anda',
        'general' => 'MK umum lintas program studi',
        'other' => 'Mata kuliah lain',
    ];

    /**
     * @return Collection<int, array{course: Course, group: string, rank: int, semester: ?int, ready: bool}>
     */
    public static function for(User $user): Collection
    {
        $courses = Course::where('is_active', true)
            ->with('programs')
            ->withCount(['questions as ready_count' => fn ($q) => $q->where('status', Question::PUBLISHED)->whereNull('issues')])
            ->orderBy('code')->get();
        $taking = $user->courses()->pluck('courses.id')->flip();
        $pid = $user->program_id;
        $sem = $user->semester;

        return $courses->map(function (Course $c) use ($taking, $pid, $sem) {
            $link = $pid ? $c->programs->firstWhere('id', $pid) : null;
            $s = $link?->pivot->suggested_semester;
            $general = $c->programs->contains(fn ($p) => $p->pivot->is_general);
            [$rank, $group] = match (true) {
                $taking->has($c->id) => [1, 'taking'],
                $link && ! $link->pivot->is_general && $sem && $s === $sem => [2, 'semester'],
                $link && ! $link->pivot->is_general && $sem && $s && abs($s - $sem) === 1 => [3, 'near'],
                $link && ! $link->pivot->is_general && ! $sem => [3, 'program'],
                $general => [4, 'general'],
                default => [5, 'other'],
            };

            return ['course' => $c, 'group' => $group, 'rank' => $rank, 'semester' => $s, 'ready' => $c->ready_count > 0];
        })
            // dalam tiap tingkat: semester saran naik (yang tanpa semester di akhir), lalu kode
            ->sortBy([['rank', 'asc'], [fn ($a, $b) => ($a['semester'] ?? 99) <=> ($b['semester'] ?? 99)], [fn ($a, $b) => strcmp($a['course']->code, $b['course']->code)]])
            ->values();
    }

    /** Apakah prodi pengguna sudah punya bank soal siap pakai. */
    public static function programHasBank(User $user): bool
    {
        return ! $user->program_id || Course::where('is_active', true)
            ->whereHas('programs', fn ($q) => $q->whereKey($user->program_id))
            ->whereHas('questions', fn ($q) => $q->where('status', Question::PUBLISHED)->whereNull('issues'))
            ->exists();
    }
}
