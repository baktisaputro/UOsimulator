<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Program;
use App\Models\Question;
use Illuminate\Support\Facades\Cache;

/**
 * Katalog publik untuk beranda tamu (PRD §4.14 C2–C3). Bentuknya ringkas (larik, bukan objek)
 * supaya ratusan MK tetap kecil. Tidak memuat isi soal atau teks BMP (§5).
 *
 * c: [kode, nama, siap(0/1), jumlah soal simulasi, menit, [[id prodi, semester saran], …], dibuat (unix)]
 * p: [id, nama, fakultas]
 */
class PublicCatalog
{
    /** Bila jumlah MK sebanyak ini atau kurang, beranda menampilkan semuanya langsung (PRD §4.14 C3). */
    public const SMALL = 12;

    public static function index(): array
    {
        return Cache::remember('katalog-publik:v1', 300, function () {
            $courses = Course::where('is_active', true)->orderBy('code')
                ->with('programs:id')
                ->withCount(['questions as obj' => fn ($q) => $q->where('status', Question::PUBLISHED)->whereNull('issues')->where('type', '!=', 'essay')])
                ->get()
                ->map(fn (Course $c) => [
                    $c->code, $c->name, $c->obj > 0 ? 1 : 0, $c->obj > 0 ? min($c->exam_n, $c->obj) : $c->exam_n, $c->exam_minutes,
                    $c->programs->map(fn ($p) => [$p->id, $p->pivot->suggested_semester])->values()->all(),
                    $c->created_at?->timestamp ?? 0,
                ])->values()->all();
            $programs = Program::where('is_active', true)->orderBy('faculty')->orderBy('name')->get(['id', 'name', 'faculty'])
                ->map(fn (Program $p) => [$p->id, $p->name, $p->faculty])->values()->all();
            $data = ['c' => $courses, 'p' => $programs];

            return $data + ['v' => substr(hash('sha256', json_encode($data)), 0, 16)];
        });
    }

    /** Data yang disisipkan ke halaman beranda tamu. */
    public static function landing(): array
    {
        $idx = self::index();
        $ready = array_values(array_filter($idx['c'], fn ($r) => $r[2] === 1));
        $small = count($idx['c']) <= self::SMALL;
        $recent = $ready;
        usort($recent, fn ($a, $b) => $b[6] <=> $a[6]);

        return [
            'total' => count($ready),
            'all' => $small ? $idx['c'] : null,
            'recent' => $small ? [] : array_slice($recent, 0, 5),
            'programs' => $small ? [] : $idx['p'],
            'idx' => $small ? null : url('/mk-indeks.json').'?v='.$idx['v'],
        ];
    }
}
