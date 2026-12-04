<?php

namespace App\Support;

use App\Models\Attempt;
use App\Models\Course;
use App\Models\Question;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Angka manajemen & laporan, dihitung dari tabel attempts (data JSON riwayat simulator).
 * Agregasi dilakukan di PHP agar sama persis di MariaDB (produksi) dan SQLite (tes).
 */
class Reports
{
    public const PASS = 30; // ambang bawaan UAS UT: 30% benar (bisa diubah per MK: courses.min_score)

    /** Persentase sesi yang mencapai ambang minimum MK-nya masing-masing. */
    public function passRate(Collection $a): ?float
    {
        if (! $a->count()) {
            return null;
        }
        $min = once(fn () => Course::pluck('min_score', 'id'));

        return round($a->filter(fn ($x) => $x->score >= ($min[$x->course_id] ?? self::PASS))->count() / $a->count() * 100);
    }

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly ?int $courseId = null,
    ) {}

    public static function lastDays(int $days = 30, ?int $courseId = null): self
    {
        return new self(CarbonImmutable::today()->subDays($days - 1), CarbonImmutable::now()->endOfDay(), $courseId);
    }

    /** @return Collection<int, Attempt> */
    public function attempts(): Collection
    {
        return once(fn () => Attempt::query()
            ->whereBetween('finished_at', [$this->from, $this->to])
            ->when($this->courseId, fn ($q) => $q->where('course_id', $this->courseId))
            ->orderBy('finished_at')
            ->get());
    }

    public function overview(): array
    {
        $a = $this->attempts();
        $students = User::where('role', 'mahasiswa');

        return [
            'students' => (clone $students)->count(),
            'new_students' => (clone $students)->whereBetween('created_at', [$this->from, $this->to])->count(),
            'active_students' => $a->pluck('user_id')->unique()->count(),
            'sessions' => $a->count(),
            'avg_score' => $a->count() ? round($a->avg('score'), 1) : null,
            'pass_rate' => $this->passRate($a),
            'questions_published' => Question::where('status', Question::PUBLISHED)->count(),
            'questions_review' => Question::where('status', Question::REVIEW)->count(),
        ];
    }

    /** Jumlah sesi & rata-rata nilai per hari, untuk grafik. */
    public function daily(): array
    {
        $byDay = $this->attempts()->groupBy(fn ($a) => $a->finished_at->toDateString());
        $out = [];
        for ($d = $this->from; $d <= $this->to; $d = $d->addDay()) {
            $g = $byDay->get($d->toDateString(), collect());
            $out[] = ['date' => $d->toDateString(), 'label' => $d->translatedFormat('d M'), 'sessions' => $g->count(), 'avg' => $g->count() ? round($g->avg('score'), 1) : null];
        }

        return $out;
    }

    public function perCourse(): array
    {
        $byCourse = $this->attempts()->groupBy('course_id');
        $courses = Course::withCount('students')->orderBy('code')->when($this->courseId, fn ($q) => $q->whereKey($this->courseId))->get();

        return $courses->map(function (Course $c) use ($byCourse) {
            $a = $byCourse->get($c->id, collect());
            $mods = $this->modulesFrom($a, $c);
            $weak = collect($mods)->filter(fn ($m) => $m['total'] >= 5)->sortBy('pct')->first();

            return [
                'id' => $c->id, 'code' => $c->code, 'name' => $c->name,
                'students' => $c->students_count,
                'active' => $a->pluck('user_id')->unique()->count(),
                'sessions' => $a->count(),
                'avg_score' => $a->count() ? round($a->avg('score'), 1) : null,
                'pass_rate' => $this->passRate($a),
                'min_score' => $c->min_score,
                'weakest' => $weak ? "M{$weak['number']} · {$weak['title']} ({$weak['pct']}%)" : null,
            ];
        })->all();
    }

    /** Penguasaan per modul untuk satu MK (gabungan byMod semua sesi). */
    public function modules(Course $course): array
    {
        return $this->modulesFrom($this->attempts()->where('course_id', $course->id), $course);
    }

    private function modulesFrom(Collection $attempts, Course $course): array
    {
        $titles = $course->modules->pluck('title', 'number');
        $agg = [];
        foreach ($attempts as $a) {
            foreach ((array) ($a->data['byMod'] ?? []) as $m => $v) {
                $agg[$m]['c'] = ($agg[$m]['c'] ?? 0) + (int) ($v['c'] ?? 0);
                $agg[$m]['t'] = ($agg[$m]['t'] ?? 0) + (int) ($v['t'] ?? 0);
            }
        }
        ksort($agg);

        return collect($agg)->map(fn ($v, $m) => [
            'number' => (int) $m, 'title' => $titles[(int) $m] ?? '-',
            'correct' => $v['c'], 'total' => $v['t'], 'pct' => $v['t'] ? (int) round($v['c'] / $v['t'] * 100) : 0,
        ])->values()->all();
    }

    /** Soal dengan tingkat salah tertinggi (minimal muncul $min kali). */
    public function hardestQuestions(Course $course, int $min = 3, int $limit = 15): array
    {
        $seen = $wrong = [];
        foreach ($this->attempts()->where('course_id', $course->id) as $a) {
            $w = array_flip((array) ($a->data['wrongIds'] ?? []));
            foreach ((array) ($a->data['qids'] ?? []) as $id) {
                $seen[$id] = ($seen[$id] ?? 0) + 1;
                if (isset($w[$id])) {
                    $wrong[$id] = ($wrong[$id] ?? 0) + 1;
                }
            }
        }
        $rows = collect($seen)->filter(fn ($n) => $n >= $min)
            ->map(fn ($n, $id) => ['id' => $id, 'seen' => $n, 'wrong' => $wrong[$id] ?? 0, 'rate' => (int) round(($wrong[$id] ?? 0) / $n * 100)])
            ->sortByDesc('rate')->take($limit)->values();
        $q = Question::where('course_id', $course->id)->whereIn('ext_id', $rows->pluck('id'))->get()->keyBy('ext_id');

        return $rows->map(fn ($r) => $r + [
            'question_id' => $q[$r['id']]->id ?? null,
            'type' => isset($q[$r['id']]) ? (Question::TYPES[$q[$r['id']]->type] ?? '') : '',
            'module' => isset($q[$r['id']]) ? "M{$q[$r['id']]->mod} KB{$q[$r['id']]->kb}" : '',
            'text' => isset($q[$r['id']]) ? mb_strimwidth($q[$r['id']]->body['q'] ?? $q[$r['id']]->body['stmt'] ?? '', 0, 140, '…') : '(soal sudah dihapus)',
        ])->all();
    }

    /** Progres per mahasiswa pada periode (dan MK, bila difilter). */
    public function students(): array
    {
        $byUser = $this->attempts()->groupBy('user_id');
        $users = User::whereIn('id', $byUser->keys())->get()->keyBy('id');

        return $byUser->map(function (Collection $a, $uid) use ($users) {
            $last = $a->sortByDesc('finished_at')->first();

            return [
                'user_id' => $uid, 'name' => $users[$uid]->name ?? '-', 'email' => $users[$uid]->email ?? '-',
                'sessions' => $a->count(),
                'courses' => $a->pluck('course_id')->unique()->count(),
                'avg_score' => round($a->avg('score'), 1),
                'best_score' => (float) $a->max('score'),
                'last_score' => (float) $last->score,
                'last_at' => $last->finished_at,
                'trend' => $a->count() >= 2 ? round((float) $last->score - (float) $a->sortBy('finished_at')->first()->score, 1) : null,
            ];
        })->sortByDesc('last_at')->values()->all();
    }
}
