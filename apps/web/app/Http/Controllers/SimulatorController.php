<?php

namespace App\Http\Controllers;

use App\Models\ActiveSession;
use App\Models\Attempt;
use App\Models\Course;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SimulatorController extends Controller
{
    /** File simulator: salinan build di resources/, atau sumber aslinya di monorepo saat dev. */
    public static function simulatorPath(): string
    {
        $built = resource_path('simulator/index.html');

        return is_file($built) ? $built : base_path('../uo-simulator/index.html');
    }

    public function page(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return $this->landing();
        }
        $cfg = [
            'api' => url('/api'),
            'csrf' => csrf_token(),
            'user' => ['name' => $user->name],
            'links' => array_filter([
                'courses' => url('/mata-kuliah'),
                'profile' => url('/profil'),
                'contribute' => url('/kontribusi'),
                'notices' => url('/pemberitahuan'),
                'admin' => $user->isAuthor() ? url('/admin') : null,
                'logout' => url('/keluar'),
            ]),
        ];

        return $this->inject('UO_API', $cfg);
    }

    /**
     * Landing page publik untuk tamu: simulator yang sama dalam mode tamu (window.UO_PUBLIC).
     * Hanya ringkasan MK (nama, format, jumlah soal terbit & valid) — tanpa isi soal maupun kunci.
     */
    private function landing()
    {
        $courses = Course::where('is_active', true)->orderBy('code')
            ->withCount([
                'questions as obj' => fn ($q) => $q->where('status', Question::PUBLISHED)->whereNull('issues')->where('type', '!=', 'essay'),
                'questions as es' => fn ($q) => $q->where('status', Question::PUBLISHED)->whereNull('issues')->where('type', 'essay'),
            ])->get()
            ->map(fn (Course $c) => ['code' => $c->code, 'libCode' => $c->code, 'name' => $c->name, 'n' => $c->exam_n, 'minutes' => $c->exam_minutes, 'obj' => $c->obj, 'es' => $c->es]);
        $cfg = ['courses' => $courses->values(), 'links' => ['register' => url('/daftar'), 'login' => url('/masuk')]];

        return $this->inject('UO_PUBLIC', $cfg);
    }

    private function inject(string $var, array $cfg)
    {
        $tag = '<script>window.'.$var.'='.json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE).'</script>';

        return response(preg_replace('/<script>/', $tag."\n<script>", file_get_contents(self::simulatorPath()), 1))
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'no-store');
    }

    /** Semua yang dibutuhkan simulator saat dibuka: MK yang diikuti + bank soal terbit, riwayat, sesi aktif. */
    public function bootstrap(Request $request)
    {
        $user = $request->user();
        $courses = $user->courses()->where('is_active', true)->with('modules')->orderBy('code')->get();
        $banks = [];
        foreach ($courses as $c) {
            $bank = $c->toBank();
            if (count($bank['questions'])) {
                $banks[$c->code] = $bank;
            }
        }

        return response()->json([
            'courses' => $courses->map(fn ($c) => ['code' => $c->code, 'libCode' => $c->lib_code, 'name' => $c->name])->values(),
            'banks' => (object) $banks,
            'history' => $user->attempts()->latest('finished_at')->limit(200)->pluck('data'),
            'active' => ActiveSession::find($user->id)?->data,
            // Pemberitahuan di aplikasi (keputusan permohonan, bank soal yang diminta sudah tersedia, dll.)
            'notices' => $user->unreadNotifications()->where('type', \App\Notifications\UserNotice::class)->latest()->limit(3)->get()
                ->map(fn ($n) => ['id' => $n->id, 'title' => $n->data['title'] ?? '', 'body' => $n->data['body'] ?? '', 'url' => $n->data['url'] ?? null])->values(),
        ]);
    }

    public function storeAttempt(Request $request)
    {
        $h = $request->validate([
            'h' => ['required', 'array'],
            'h.id' => ['required', 'string', 'max:40'],
            'h.code' => ['required', 'string', 'max:20'],
            'h.mode' => ['required', 'in:ujian,belajar,evaluasi'],
            'h.score' => ['required', 'numeric', 'between:0,100'],
            'h.at' => ['required', 'integer'],
        ])['h'];
        $full = $request->input('h');
        abort_if(strlen(json_encode($full)) > 500_000, 413, 'Data riwayat terlalu besar.');
        $course = $this->enrolledCourse($request, $h['code']);

        Attempt::updateOrCreate(
            ['user_id' => $request->user()->id, 'client_id' => $h['id']],
            ['course_id' => $course->id, 'mode' => $h['mode'], 'score' => $h['score'], 'data' => $full,
                'finished_at' => now()->setTimestamp(intdiv($h['at'], 1000))],
        );

        return response()->noContent();
    }

    public function putActive(Request $request)
    {
        $s = $request->validate(['s' => ['required', 'array'], 's.code' => ['required', 'string', 'max:20']])['s'];
        $full = $request->input('s');
        abort_if(strlen(json_encode($full)) > 500_000, 413, 'Data sesi terlalu besar.');
        $this->enrolledCourse($request, $s['code']);
        ActiveSession::updateOrCreate(['user_id' => $request->user()->id], ['data' => $full]);

        return response()->noContent();
    }

    public function deleteActive(Request $request)
    {
        ActiveSession::where('user_id', $request->user()->id)->delete();

        return response()->noContent();
    }

    /** Error dari browser pengguna (mis. gagal memuat bank soal), dicatat untuk diagnosa. */
    public function clientLog(Request $request)
    {
        $d = $request->validate(['where' => 'required|string|max:20', 'message' => 'required|string|max:500', 'stack' => 'nullable|string|max:2000', 'url' => 'nullable|string|max:300']);
        Log::warning('client-error', $d + ['user_id' => $request->user()->id, 'ua' => substr((string) $request->userAgent(), 0, 300)]);

        return response()->noContent();
    }

    private function enrolledCourse(Request $request, string $code): Course
    {
        $course = $request->user()->courses()->where('code', $code)->first();
        abort_unless($course, 403, 'Anda tidak terdaftar di mata kuliah ini.');

        return $course;
    }
}
