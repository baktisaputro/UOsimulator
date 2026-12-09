<?php

namespace App\Http\Controllers;

use App\Models\ActiveSession;
use App\Models\Attempt;
use App\Models\Course;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
            'user' => ['id' => $user->id, 'name' => $user->name, 'hasProgram' => (bool) $user->program_id],
            'links' => array_filter([
                'courses' => url('/mata-kuliah'),
                'addCourse' => url('/mata-kuliah/tambah'),
                'profile' => url('/profil'),
                'contribute' => url('/kontribusi'),
                'notices' => url('/pemberitahuan'),
                'notifSettings' => url('/pengaturan/notifikasi'),
                'invite' => url('/undang'),
                'password' => url('/pengaturan/kata-sandi'),
                'admin' => $user->isAuthor() ? url('/admin') : null,
                'logout' => url('/keluar'),
            ]),
            'menu' => \App\Support\AccountMenu::items($user),
            // Pencarian MK di beranda mahasiswa: katalog yang sama dengan beranda tamu (semua MK bila sedikit, atau URL indeks berversi).
            'flash' => session('status'),
            'catalog' => array_intersect_key(\App\Support\PublicCatalog::landing(), ['all' => 1, 'idx' => 1]),
            // Beranda dirender langsung dari data ini (tanpa menunggu bank soal); bank per MK diambil di latar.
            'boot' => $this->bootData($user, false, self::device($request)),
            // PRD §4.9 B: ajakan "Belajar bersama?" membawa tautan /r/KODE milik pengguna; teks manfaat dari konfigurasi.
            'invite' => ($code = \App\Support\Referrals::personalCode($user))->active
                ? ['link' => url('/r/'.$code->code), 'copy' => config('simulator.invite.benefit_copy'), 'snoozeDays' => config('simulator.invite.snooze_days')] : null,
        ];
        \App\Support\AccountSignals::touch($user, self::device($request));

        return $this->inject('UO_API', $cfg);
    }

    /**
     * Landing page publik untuk tamu (PRD §4.14): halaman Blade tersendiri dengan data window.UO_PUBLIC untuk pencarian.
     * Hanya ringkasan MK (nama, format, jumlah soal terbit & valid) — tanpa isi soal maupun kunci.
     */
    private function landing()
    {
        $cfg = \App\Support\PublicCatalog::landing() + [
            'csrf' => csrf_token(),
            'links' => ['register' => url('/daftar'), 'login' => url('/masuk'), 'terms' => url('/syarat'), 'contribute' => url('/kontribusi'), 'miss' => url('/cari-kosong')],
        ];

        // Halaman ringan yang dirender di server (bukan simulator 100 KB): isi tampil sejak byte pertama di HP lambat.
        return response()->view('beranda', ['cfg' => $cfg])->header('Cache-Control', 'no-store');
    }

    private const FONTS = [
        'https://fonts.gstatic.com/s/ibmplexsans/v23/zYXzKVElMYYaJe8bpLHnCwDKr932-G7dytD-Dmu1syxeKYY.woff2' => '/fonts/plex-sans-v23.woff2',
        'https://fonts.gstatic.com/s/ibmplexmono/v23/-F6qfjptAgt5VM-kVkqdyU8n3twJwlBFgg.woff2' => '/fonts/plex-mono-500-v23.woff2',
    ];

    /**
     * Simulator dipecah saat disajikan: skrip utama (±74 KB) dan CSS utama (±27 KB) menjadi berkas
     * /aset/simulator-<hash>.js|css yang boleh disimpan browser selamanya. Kunjungan berikutnya ke beranda hanya
     * mengunduh HTML kecil + data akun. Sumbernya tetap satu index.html (mode mandiri tidak berubah).
     *
     * @return array{html: string, js: string, css: string, hash: array{js: string, css: string}}
     */
    public static function simulatorParts(): array
    {
        static $memo = [];
        $src = file_get_contents(self::simulatorPath());
        $corePath = dirname(self::simulatorPath()).'/uo-core.js';
        $key = md5($src.(is_file($corePath) ? md5_file($corePath) : ''));
        if (isset($memo[$key])) {
            return $memo[$key];
        }
        $biggest = function (string $tag) use ($src) {
            preg_match_all('/<'.$tag.'>(.*?)<\/'.$tag.'>/s', $src, $m, PREG_OFFSET_CAPTURE);

            return collect($m[0])->sortByDesc(fn ($x) => strlen($x[0]))->first();
        };
        $js = $biggest('script');
        $css = $biggest('style');
        $out = ['js' => substr($js[0], 8, -9), 'css' => substr($css[0], 7, -8)];
        // Logika bersama (packages/uo-core, docs/migrasi-nsh.md): disisipkan di depan skrip utama agar tetap satu berkas ber-hash.
        $core = dirname(self::simulatorPath()).'/uo-core.js';
        if (str_contains($src, '<script src="uo-core.js"></script>')) {
            $out['js'] = (is_file($core) ? file_get_contents($core) : throw new \RuntimeException('uo-core.js tidak ada di samping simulator')).";\n".$out['js'];
        }
        $out['hash'] = ['js' => substr(hash('sha256', $out['js']), 0, 12), 'css' => substr(hash('sha256', $out['css']), 0, 12)];
        // hapus dari belakang dulu agar posisi yang lain tetap benar
        $html = $src;
        foreach (collect([$js, $css])->sortByDesc(fn ($x) => $x[1]) as $b) {
            $html = substr_replace($html, '', $b[1], strlen($b[0]));
        }
        $html = str_replace('<script src="uo-core.js"></script>', '', $html);
        // Paling atas di <head>: pemindai pramuat browser langsung mengunduh keduanya; skrip jalan setelah HTML diurai.
        $html = preg_replace('/(<meta name="viewport"[^>]*>)/', '$1'."\n"
            .'<link rel="stylesheet" href="/aset/simulator-'.$out['hash']['css'].'.css">'."\n"
            .'<script defer src="/aset/simulator-'.$out['hash']['js'].'.js"></script>', $html, 1);

        return $memo[$key] = $out + ['html' => $html];
    }

    /** URL aset simulator saat ini, untuk diambil di latar dari halaman Masuk/Daftar/Pilih MK. */
    public static function assetUrls(): array
    {
        $h = self::simulatorParts()['hash'];

        return ['/aset/simulator-'.$h['css'].'.css', '/aset/simulator-'.$h['js'].'.js'];
    }

    public function asset(string $hash, string $ext)
    {
        $p = self::simulatorParts();
        abort_unless(hash_equals($p['hash'][$ext], $hash), 404);

        return response($p[$ext])
            ->header('Content-Type', ($ext === 'js' ? 'application/javascript' : 'text/css').'; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=31536000, immutable');
    }

    private function inject(string $var, array $cfg)
    {
        $tag = '<script>window.'.$var.'='.json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE).'</script>';
        // data akun sebelum skrip apa pun (skrip utama defer membacanya saat jalan)
        $html = str_replace('</head>', $tag."\n</head>", self::simulatorParts()['html']);
        // Font dari server sendiri (public/fonts, OFL): tanpa koneksi ke host lain.
        $html = str_replace(array_keys(self::FONTS), array_values(self::FONTS), $html);

        return response($html)
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'no-store');
    }

    /** Versi bank = hash isinya; dipakai di URL bank supaya browser boleh menyimpannya selamanya. */
    public static function bankVersion(array $bank): string
    {
        return substr(hash('sha256', json_encode($bank)), 0, 16);
    }

    /** Tandai/lepas MK favorit (hanya MK yang diikuti pengguna). PUT /api/favorit/{code} {on: bool} */
    public function putFavorite(Request $request, string $code)
    {
        $on = $request->validate(['on' => ['required', 'boolean']])['on'];
        $course = $request->user()->courses()->where('code', $code)->first();
        abort_unless($course, 404);
        $request->user()->courses()->updateExistingPivot($course->id, ['favorite_at' => $on ? now() : null]);

        return response()->json(['code' => $code, 'fav' => (bool) $on]);
    }

    /**
     * Data awal simulator: MK yang diikuti (+ ringkasan & versi bank), riwayat, sesi aktif, pemberitahuan.
     * $withBanks: sertakan isi bank (endpoint lama /api/bootstrap); halaman memakai false.
     */
    private function bootData($user, bool $withBanks, ?string $device): array
    {
        $courses = $user->courses()->where('is_active', true)->with('modules')->orderBy('code')->get();
        $banks = [];
        $list = [];
        foreach ($courses as $c) {
            $bank = $c->toBank();
            $row = ['code' => $c->code, 'libCode' => $c->lib_code, 'name' => $c->name, 'fav' => (bool) $c->pivot?->favorite_at];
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
            // Di halaman: ringkasan saja (statistik beranda, rotasi, remedial). Detail jawaban diambil saat hasil dibuka.
            'history' => $user->attempts()->latest('finished_at')->limit(200)->pluck('data')
                ->map(fn ($h) => $withBanks ? $h : self::attemptSummary($h))->values(),
            // Sesi berjalan perangkat ini (lengkap) + sesi perangkat lain (ringkasan, untuk dilanjutkan/dihapus). PRD §4.9 A.
            ...$this->sessions($user, $device),
            // Pemberitahuan di aplikasi (keputusan permohonan, bank soal yang diminta sudah tersedia, dll.)
            ...(function () use ($user) {
                $feed = collect(NotificationController::feed($user, 50))->where('read', false);

                return ['unread' => $feed->count(), 'notices' => $feed->where('priority', 'penting')->take(2)
                    ->map(fn ($n) => ['id' => $n['id'], 'title' => $n['title'], 'body' => $n['body'], 'url' => $n['url']])->values()];
            })(),
        ];
    }

    /** Bagian berat riwayat (jawaban, urutan opsi, jawaban esai) yang tidak perlu untuk beranda. */
    public const ATTEMPT_HEAVY = ['answers', 'order', 'essay'];

    public static function attemptSummary(array $h): array
    {
        return array_diff_key($h, array_flip(self::ATTEMPT_HEAVY)) + ['lite' => true];
    }

    /** Detail satu sesi (untuk halaman hasil), hanya milik sendiri. */
    public function attempt(Request $request, string $id)
    {
        $a = $request->user()->attempts()->where('client_id', $id)->firstOrFail();

        return response()->json($a->data)->setPrivate();
    }

    /** Endpoint lama (semua bank sekaligus); tetap ada untuk kompatibilitas. */
    public function bootstrap(Request $request)
    {
        \App\Support\AccountSignals::touch($request->user(), self::device($request));
        return response()->json($this->bootData($request->user(), true, self::device($request)));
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

    /** PRD §4.12 D: satu butir kemudahan (1–5), disimpan tanpa identitas pengguna. */
    public function storeEase(Request $request)
    {
        $v = $request->validate([
            'score' => 'required|integer|between:1,5',
            'code' => 'nullable|string|max:20',
            'mode' => 'nullable|in:ujian,belajar,evaluasi',
        ]);
        \App\Models\EaseRating::create(['score' => $v['score'], 'course_code' => $v['code'] ?? null, 'mode' => $v['mode'] ?? null]);

        return response()->noContent();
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

    public static function device(Request $request): ?string
    {
        return $request->attributes->get('device_id');
    }

    private function sessions($user, ?string $device): array
    {
        $rows = ActiveSession::where('user_id', $user->id)->latest('updated_at')->get();
        $mine = $device ? $rows->firstWhere('device_id', $device) : null;

        return [
            'active' => $mine?->data,
            'otherSessions' => $rows->reject(fn ($r) => $mine && $r->is($mine))->map->summary($device)->values(),
        ];
    }

    /** Simpan sesi berjalan perangkat ini. 409 bila sesi yang sama sudah dilanjutkan di perangkat lain. */
    public function putActive(Request $request)
    {
        $s = $request->validate(['s' => ['required', 'array'], 's.code' => ['required', 'string', 'max:20'], 's.id' => ['nullable', 'string', 'max:60']])['s'];
        $full = $request->input('s');
        abort_if(strlen(json_encode($full)) > 500_000, 413, 'Data simulasi terlalu besar.');
        $this->enrolledCourse($request, $s['code']);
        $user = $request->user();
        $device = self::device($request);
        $sid = $s['id'] ?? null;
        if ($sid && ActiveSession::where('user_id', $user->id)->where('sid', $sid)->where('device_id', '!=', $device)->exists()) {
            return response()->json(['message' => 'Simulasi ini sudah dilanjutkan di perangkat lain.', 'moved' => true], 409);
        }
        $row = ActiveSession::updateOrCreate(['user_id' => $user->id, 'device_id' => $device], ['sid' => $sid, 'data' => $full]);
        \App\Support\AccountSignals::onSessionSaved($user, $device);
        // Batas sesi berjalan per akun: hapus yang terlama.
        ActiveSession::where('user_id', $user->id)->whereKeyNot($row->id)->latest('updated_at')
            ->skip(max(0, config('simulator.max_active_sessions') - 1))->take(100)->get()->each->delete();

        return response()->noContent();
    }

    /** Hapus sesi berjalan perangkat ini (mis. setelah selesai). */
    public function deleteActive(Request $request)
    {
        ActiveSession::where('user_id', $request->user()->id)->where('device_id', self::device($request))->delete();

        return response()->noContent();
    }

    /** Hapus satu sesi berjalan milik akun ini (tombol Hapus di daftar sesi). */
    public function deleteSession(Request $request, int $id)
    {
        ActiveSession::where('user_id', $request->user()->id)->whereKey($id)->firstOrFail()->delete();

        return response()->noContent();
    }

    /**
     * Lanjutkan sesi dari perangkat lain di perangkat ini. Bila perangkat ini juga punya sesi berjalan,
     * keduanya bertukar perangkat (tidak ada sesi yang hilang).
     */
    public function takeSession(Request $request, int $id)
    {
        $user = $request->user();
        $device = self::device($request);
        $target = ActiveSession::where('user_id', $user->id)->whereKey($id)->firstOrFail();
        if ($target->device_id !== $device) {
            if (! str_starts_with($target->device_id, ActiveSession::LEGACY)) {
                \App\Support\AccountSignals::onTakeover($user, $device);
            }
            DB::transaction(function () use ($user, $device, $target) {
                $mine = ActiveSession::where('user_id', $user->id)->where('device_id', $device)->lockForUpdate()->first();
                $from = $target->device_id === ActiveSession::LEGACY ? ActiveSession::LEGACY.'-'.Str::random(8) : $target->device_id;
                if ($mine) {
                    $mine->update(['device_id' => '~tukar']);
                }
                $target->update(['device_id' => $device]);
                $mine?->update(['device_id' => $from]);
            });
        }

        return response()->json(['active' => $target->fresh()->data] + $this->sessions($user, $device));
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
