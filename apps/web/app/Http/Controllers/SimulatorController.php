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
            // Beranda dirender langsung dari data ini (tanpa menunggu bank soal); bank per MK diambil di latar.
            'boot' => $this->bootData($user, false),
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

    /** Versi bank = hash isinya; dipakai di URL bank supaya browser boleh menyimpannya selamanya. */
    public static function bankVersion(array $bank): string
    {
        return substr(hash('sha256', json_encode($bank)), 0, 16);
    }

    /**
     * Data awal simulator: MK yang diikuti (+ ringkasan & versi bank), riwayat, sesi aktif, pemberitahuan.
     * $withBanks: sertakan isi bank (endpoint lama /api/bootstrap); halaman memakai false.
     */
    private function bootData($user, bool $withBanks): array
    {
        $courses = $user->courses()->where('is_active', true)->with('modules')->orderBy('code')->get();
        $banks = [];
        $list = [];
        foreach ($courses as $c) {
            $bank = $c->toBank();
            $row = ['code' => $c->code, 'libCode' => $c->lib_code, 'name' => $c->name];
            if ($qs = $bank['questions']) {
                $types = array_column($qs, 'type');
                $obj = count(array_filter($types, fn ($t) => $t !== 'essay'));
                $row['v'] = self::bankVersion($bank);
                $row['sum'] = ['name' => $bank['name'], 'obj' => $obj, 'es' => count($types) - $obj, 'mods' => count($bank['modules']),
                    'types' => array_values(array_unique($types)), 'exam' => $bank['exam'], 'minScore' => $bank['minScore']];
                $banks[$c->code] = $bank;
            }
            $list[] = $row;
        }

        return [
            'courses' => $list,
            ...($withBanks ? ['banks' => (object) $banks] : []),
            'history' => $user->attempts()->latest('finished_at')->limit(200)->pluck('data'),
            'active' => ActiveSession::find($user->id)?->data,
            // Pemberitahuan di aplikasi (keputusan permohonan, bank soal yang diminta sudah tersedia, dll.)
            'notices' => $user->unreadNotifications()->where('type', \App\Notifications\UserNotice::class)->latest()->limit(3)->get()
                ->map(fn ($n) => ['id' => $n->id, 'title' => $n->data['title'] ?? '', 'body' => $n->data['body'] ?? '', 'url' => $n->data['url'] ?? null])->values(),
        ];
    }

    /** Endpoint lama (semua bank sekaligus); tetap ada untuk kompatibilitas. */
    public function bootstrap(Request $request)
    {
        return response()->json($this->bootData($request->user(), true));
    }

    /**
     * Bank satu MK. URL membawa ?v=<hash isi>: bila cocok, boleh disimpan browser selamanya (immutable),
     * jadi kunjungan berikutnya tanpa unduhan. Bank berubah → hash baru → URL baru. Hanya untuk MK yang diikuti.
     */
    public function bank(Request $request, string $code)
    {
        $course = $this->enrolledCourse($request, $code);
        abort_unless($course->is_active, 404);
        $bank = $course->load('modules')->toBank();
        abort_unless(count($bank['questions']), 404, 'Bank soal belum tersedia.');
        $v = self::bankVersion($bank);
        $res = response()->json($bank)->setEtag($v)->setPrivate();
        if ($request->query('v') === $v) {
            $res->setMaxAge(31536000)->setImmutable();
        } else {
            $res->headers->addCacheControlDirective('no-cache');
        }
        $res->isNotModified($request);

        return $res;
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
