<?php

namespace App\Support;

use App\Models\Course;
use App\Models\CourseRequest;
use App\Models\Program;
use App\Models\Question;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * PRD §4.5 "Penghubung": permintaan bank soal (§4.4) = kebutuhan, kontributor = pasokan.
 * Papan peluang hanya menampilkan angka agregat di atas ambang, tidak pernah identitas peminta.
 */
class Opportunities
{
    public static function threshold(): int
    {
        return max(1, (int) config('kontributor.opportunity_threshold'));
    }

    /** Ringkasan per MK: permintaan, kontributor, daftar tunggu, soal terbit vs target. */
    public static function supply(): Collection
    {
        $requests = CourseRequest::whereNotNull('course_id')->selectRaw('course_id, COUNT(DISTINCT user_id) n')->groupBy('course_id')->pluck('n', 'course_id');
        $contributors = DB::table('contributor_courses')->join('users', 'users.id', '=', 'contributor_courses.user_id')
            ->where('users.role', 'penyusun')->selectRaw('course_id, COUNT(*) n')->groupBy('course_id')->pluck('n', 'course_id');
        $waitlist = DB::table('contributor_application_courses as c')->join('contributor_applications as a', 'a.id', '=', 'c.application_id')
            ->where('a.status', 'waitlisted')->selectRaw('c.course_id, COUNT(DISTINCT a.user_id) n')->groupBy('c.course_id')->pluck('n', 'course_id');
        $programs = CourseRequest::whereNotNull('course_id')->join('programs', 'programs.id', '=', 'course_requests.program_id')
            ->select('course_id', 'programs.name')->distinct()->get()->groupBy('course_id')->map(fn ($g) => $g->pluck('name')->sort()->join(', '));

        return Course::where('is_active', true)
            ->withCount(['questions as ready' => fn ($q) => $q->where('status', Question::PUBLISHED)->whereNull('issues')->where('type', '!=', 'essay')])
            ->orderBy('code')->get()
            ->map(function (Course $c) use ($requests, $contributors, $waitlist, $programs) {
                $target = (int) ($c->exam_n ?: 50);

                return (object) [
                    'course' => $c, 'requests' => (int) ($requests[$c->id] ?? 0), 'contributors' => (int) ($contributors[$c->id] ?? 0),
                    'waitlisted' => (int) ($waitlist[$c->id] ?? 0), 'ready' => (int) $c->ready, 'target' => $target,
                    'programs' => $programs[$c->id] ?? '', 'gap' => ($requests[$c->id] ?? 0) >= self::threshold() && ! ($contributors[$c->id] ?? 0),
                ];
            });
    }

    /** Program studi tanpa satu pun MK siap, beserta jumlah peminta (MK atau prodi). */
    public static function programsWithoutBank(): Collection
    {
        $ready = Course::where('is_active', true)->whereHas('questions', fn ($q) => $q->where('status', Question::PUBLISHED)->whereNull('issues'))->pluck('id');
        $req = CourseRequest::selectRaw('program_id, COUNT(DISTINCT user_id) n')->groupBy('program_id')->pluck('n', 'program_id');

        return Program::where('is_active', true)->whereDoesntHave('courses', fn ($q) => $q->whereIn('courses.id', $ready))
            ->orderBy('name')->get()->map(fn ($p) => (object) ['program' => $p, 'requests' => (int) ($req[$p->id] ?? 0)])
            ->filter(fn ($o) => $o->requests > 0)->sortByDesc('requests')->values();
    }

    /** Papan peluang: MK di bawah target (diurutkan menurut permintaan) + prodi yang belum punya bank soal. */
    public static function board(): array
    {
        $courses = self::supply()->filter(fn ($o) => $o->ready < $o->target)
            ->sortBy([fn ($a, $b) => $b->requests <=> $a->requests, fn ($a, $b) => $a->ready <=> $b->ready])->values();

        return ['courses' => $courses, 'programs' => self::programsWithoutBank(), 'threshold' => self::threshold()];
    }

    /** Angka permintaan untuk publik: hanya bila >= ambang. */
    public static function publicCount(int $n): ?int
    {
        return $n >= self::threshold() ? $n : null;
    }

    /**
     * Penutup siklus: beri tahu peminta saat bank soal MK yang diminta (atau MK pertama di prodinya) tersedia.
     * Idempoten lewat course_requests.notified_at.
     */
    public static function notifyReady(Course $course): int
    {
        if (! $course->questions()->where('status', Question::PUBLISHED)->whereNull('issues')->exists()) {
            return 0;
        }
        $programIds = $course->programs()->pluck('programs.id');
        $pending = CourseRequest::whereNull('notified_at')
            ->where(fn ($q) => $q->where('course_id', $course->id)
                ->orWhere(fn ($q) => $q->whereNull('course_id')->whereIn('program_id', $programIds)))
            ->with('user')->get();
        foreach ($pending->groupBy('user_id') as $rows) {
            $u = $rows->first()->user;
            if ($u) {
                Contributor::notifyUser($u, "Bank soal {$course->code} sudah tersedia",
                    "{$course->code} · {$course->name} kini bisa dipakai latihan. Tambahkan di halaman Mata kuliah.", '/mata-kuliah');
            }
        }
        CourseRequest::whereIn('id', $pending->pluck('id'))->update(['notified_at' => now()]);

        return $pending->count();
    }
}
