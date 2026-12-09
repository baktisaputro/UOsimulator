<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\ExtensionDownload;
use App\Models\ExtensionRelease;
use App\Models\ExtensionToken;
use App\Models\PointEntry;
use App\Models\PointRule;
use App\Support\Points;
use App\Models\Program;
use App\Support\Contributor;
use App\Support\Opportunities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * PRD §4.5: formulir kontributor, papan peluang, tambahan cakupan, izin dihubungi, halaman Ekstensi & Panduan.
 * Platform tidak memverifikasi akses library UT; dasar kepercayaan adalah Perjanjian Kontributor + review soal.
 */
class ContributorController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $last = $user->contributorApplications()->with('courses')->latest('id')->first();
        // Isian otomatis: permohonan sebelumnya, lalu profil; ?prodi= & ?mk= dari ajakan "Bantu susun soalnya".
        $prefill = [
            'full_name' => $last->full_name ?? $user->name,
            'program_id' => $request->integer('prodi') ?: ($last->program_id ?? $user->program_id),
            'program_other' => $last->program_other ?? null,
            'semester' => $last->semester ?? $user->semester,
            'whatsapp' => $last && ! $last->contact_purged_at ? $last->whatsapp : null,
            'course_ids' => array_values(array_filter(array_merge($last?->courses->pluck('id')->all() ?? [], [$request->integer('mk')]))),
        ];

        return view('kontribusi', [
            'user' => $user,
            'isContributor' => $user->isAuthor(),
            'application' => $last,
            'open' => Contributor::open(),
            'needsVerify' => Contributor::needsEmailVerification($user),
            'programs' => Program::where('is_active', true)->orderBy('faculty')->orderBy('name')->get()->groupBy(fn ($p) => $p->faculty ?: 'Lainnya'),
            'courses' => Course::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'prefill' => $prefill,
            'agreement' => Contributor::embedded(Contributor::agreement()),
            'agreementVersion' => Contributor::agreementVersion(),
            'tosVersion' => Contributor::tosVersion(),
            'agreementAccepted' => Contributor::hasAcceptedAgreement($user),
            'approvedCourses' => $user->isAdmin() ? null : $user->contributorCourses()->orderBy('code')->get(),
            'scopePending' => $user->isAuthor() ? \App\Models\ContributorScopeRequest::where('user_id', $user->id)->where('status', 'pending')->pluck('course_id')->all() : [],
            'board' => Opportunities::board(),
            'hasConsent' => $user->contributorApplications()->where('allow_recontact', true)->whereNull('contact_purged_at')->exists(),
            'balance' => $user->isAuthor() ? Points::balance($user) : null,
            'connections' => $user->isAuthor() ? ExtensionToken::active()->where('user_id', $user->id)->latest('id')->get() : collect(),
            'entries' => $user->isAuthor() ? PointEntry::where('user_id', $user->id)->with('question.course')->latest('id')->limit(50)->get() : collect(),
            'pointRules' => $user->isAuthor() ? ['tunda' => PointRule::value('tunda_hari', null, 14)] : null,
            'notices' => collect(NotificationController::feed($user, 20))->where('read', false)->where('priority', 'penting')->take(3)->values(),
        ]);
    }

    public function apply(Request $request)
    {
        $user = $request->user();
        abort_if($user->isAuthor(), 409, 'Anda sudah kontributor.');
        if (! Contributor::open()) {
            return back()->withErrors(['full_name' => 'Pendaftaran kontributor belum dibuka.']);
        }
        if (Contributor::needsEmailVerification($user)) {
            return back()->withErrors(['contact_email' => 'Verifikasi email akun Anda dulu.']);
        }
        if (Contributor::pendingApplication($user)) {
            return back()->withErrors(['full_name' => 'Permohonan Anda masih menunggu keputusan admin.']);
        }
        $d = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:100'],
            'program' => ['required', 'string'],
            'program_other' => ['nullable', 'required_if:program,lainnya', 'string', 'max:120'],
            'semester' => ['required', 'integer', 'between:1,14'],
            'contact_email' => ['required', 'email', function ($attr, $v, $fail) use ($user) {
                if (mb_strtolower(trim($v)) !== mb_strtolower($user->email)) {
                    $fail('Email konfirmasi harus sama persis dengan email akun Anda.');
                }
            }],
            'whatsapp' => ['nullable', 'string', 'max:25', function ($attr, $v, $fail) {
                if ($v !== null && $v !== '' && ! Contributor::normalizeWhatsapp($v)) {
                    $fail('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.');
                }
            }],
            'course_ids' => ['nullable', 'array', 'max:20'],
            'course_ids.*' => ['integer', Rule::exists('courses', 'id')],
            'allow_recontact' => ['nullable', 'boolean'],
            'accept_tos' => ['accepted'],
            'accept_agreement' => ['accepted'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'program.required' => 'Pilih program studi.',
            'program_other.required_if' => 'Tulis nama program studi Anda.',
            'semester.required' => 'Semester wajib diisi.', 'semester.between' => 'Semester harus 1–14.',
            'contact_email.required' => 'Ketik ulang email akun Anda.',
            'accept_tos.accepted' => 'Setujui Syarat & Ketentuan.',
            'accept_agreement.accepted' => 'Setujui Perjanjian Kontributor.',
        ]);
        $programId = $d['program'] === 'lainnya' ? null : (int) $d['program'];
        if ($programId && ! Program::whereKey($programId)->where('is_active', true)->exists()) {
            return back()->withInput()->withErrors(['program' => 'Program studi tidak dikenal.']);
        }
        Contributor::submit($user, [
            'full_name' => trim($d['full_name']), 'program_id' => $programId, 'program_other' => $d['program_other'] ?? null,
            'semester' => (int) $d['semester'], 'whatsapp' => Contributor::normalizeWhatsapp($d['whatsapp'] ?? null),
            'course_ids' => array_map('intval', $d['course_ids'] ?? []), 'allow_recontact' => $request->boolean('allow_recontact'),
        ]);

        return redirect('/kontribusi')->with('status', 'Permohonan terkirim. Admin akan meninjaunya, dan Anda akan diberi tahu di sini.');
    }

    /** Cabut izin dihubungi lagi: kontak langsung dihapus. */
    public function withdrawConsent(Request $request)
    {
        Contributor::withdrawConsent($request->user());

        return redirect('/kontribusi')->with('status', 'Izin dihubungi lagi dicabut. Email kontak dan nomor WhatsApp Anda sudah dihapus.');
    }

    /** Kontributor mengajukan tambahan cakupan MK dari papan peluang. */
    public function requestScope(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'penyusun', 403);
        $c = Course::findOrFail($request->integer('course_id'));
        if ($user->canContributeTo($c->id)) {
            return back()->with('status', "{$c->code} sudah termasuk MK yang boleh Anda susun.");
        }
        Contributor::requestScope($user, $c);

        return back()->with('status', "Permintaan Tambah MK {$c->code} terkirim ke admin.");
    }


    public function extension(Request $request)
    {
        $user = $request->user();
        if (! $user->isAuthor()) {
            return redirect('/kontribusi')->with('status', 'Ekstensi & panduan tersedia untuk kontributor. Daftar dulu di bawah ini.');
        }

        return view('kontribusi-ekstensi', [
            'latest' => ExtensionRelease::latest(),
            'releases' => ExtensionRelease::orderByDesc('released_at')->orderByDesc('id')->get(),
            'accepted' => Contributor::hasAcceptedAgreement($user),
            'agreement' => Contributor::embedded(Contributor::agreement()),
            'agreementVersion' => Contributor::agreementVersion(),
            'guide' => Contributor::guide(),
        ]);
    }

    /** Sambungkan ekstensi (kirim soal dari ekstensi). GET: penjelasan; POST: buat token dan serahkan ke ekstensi. */
    public function connectPage(Request $request)
    {
        $user = $request->user();
        if (! $user->isAuthor()) {
            return redirect('/kontribusi')->with('status', 'Sambungan ekstensi tersedia untuk kontributor.');
        }

        return view('kontribusi-sambungkan', ['accepted' => $user->isAdmin() || Contributor::hasAcceptedAgreement($user)]);
    }

    public function connect(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isAuthor(), 403);
        if (! $user->isAdmin() && ! Contributor::hasAcceptedAgreement($user)) {
            return redirect('/kontribusi')->with('status', 'Setujui Perjanjian Kontributor dulu, lalu sambungkan ekstensi.');
        }
        [, $raw] = ExtensionToken::issue($user, \Illuminate\Support\Str::limit((string) $request->userAgent(), 76));

        return response()->view('kontribusi-sambungkan', ['token' => $raw, 'name' => $user->name])
            ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function disconnect(Request $request, int $id)
    {
        ExtensionToken::where('user_id', $request->user()->id)->whereKey($id)->whereNull('revoked_at')->update(['revoked_at' => now()]);

        return redirect('/kontribusi#sambungan')->with('status', 'Sambungan ekstensi diputus.');
    }

    public function acceptAgreement(Request $request)
    {
        abort_unless($request->user()->isAuthor(), 403);
        $request->validate(['agree' => ['accepted']], ['agree.accepted' => 'Centang persetujuan Perjanjian Kontributor.']);
        Contributor::acceptAgreement($request->user());

        return redirect($request->input('back') === 'kontribusi' ? '/kontribusi' : '/kontribusi/ekstensi')->with('status', 'Perjanjian Kontributor disetujui.');
    }

    public function download(Request $request, string $version)
    {
        $user = $request->user();
        abort_unless($user->isAuthor(), 403);
        $release = ExtensionRelease::where('version', $version)->firstOrFail();
        abort_if($release->isRevoked(), 410, 'Versi ini sudah ditarik. Unduh versi terbaru.');
        if (! Contributor::hasAcceptedAgreement($user)) {
            return redirect('/kontribusi/ekstensi')->withErrors(['agree' => 'Setujui Perjanjian Kontributor versi terbaru sebelum mengunduh.']);
        }
        abort_unless(Storage::disk('local')->exists($release->file_path), 404);
        ExtensionDownload::create(['user_id' => $user->id, 'release_id' => $release->id]);

        return Storage::disk('local')->download($release->file_path, "ut-modul-loader-{$release->version}.zip", ['Content-Type' => 'application/zip']);
    }

    /** Halaman publik teks S&K dan Perjanjian (ditautkan dari form daftar & formulir kontributor). */
    /**
     * PRD §4.7: versi ekstensi untuk cek pembaruan dari popup. Publik, tanpa login dan tanpa data pengguna; hanya jalur
     * ini yang diberi CORS terbuka sehingga ekstensi tidak butuh izin host baru.
     */
    public function extensionVersions()
    {
        $data = [
            'latest' => ExtensionRelease::where('status', 'latest')->value('version'),
            'revoked' => ExtensionRelease::where('status', 'revoked')->orderBy('id')->pluck('version')->values(),
            'download' => url('/kontribusi/ekstensi'),
        ];

        return response()->json($data)->header('Access-Control-Allow-Origin', '*')->header('Cache-Control', 'public, max-age=900');
    }

    public function doc(string $which)
    {
        return view('dokumen', match ($which) {
            'syarat' => ['title' => 'Syarat & Ketentuan', 'html' => Contributor::tos()],
            'privasi-ekstensi' => ['title' => 'Kebijakan privasi ekstensi', 'html' => Contributor::extensionPrivacy()],
            default => ['title' => 'Perjanjian Kontributor', 'html' => Contributor::agreement()],
        });
    }
}
