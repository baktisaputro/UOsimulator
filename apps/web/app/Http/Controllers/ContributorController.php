<?php

namespace App\Http\Controllers;

use App\Models\ContributorApplication;
use App\Models\Course;
use App\Models\ExtensionDownload;
use App\Models\ExtensionRelease;
use App\Support\Contributor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * PRD §4.5: pendaftaran kontributor, halaman Ekstensi & Panduan, unduhan terkendali.
 * Platform tidak memverifikasi akses library UT; dasar kepercayaan adalah pernyataan diri + review soal.
 */
class ContributorController extends Controller
{
    /** Pernyataan wajib saat mendaftar (kunci => teks). */
    public const STATEMENTS = [
        'access' => 'Saya punya akses sah ke modul mata kuliah yang saya pilih.',
        'own_session' => 'Saya hanya memakai sesi login UT milik saya sendiri.',
        'own_words' => 'Saya menulis soal dan pembahasan dengan kata-kata saya sendiri.',
        'no_sharing' => 'Saya tidak mengunggah atau membagikan teks modul, termasuk hasil ekspor ekstensi.',
        'terms' => 'Saya sudah membaca dan menyetujui syarat kontribusi.',
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        return view('kontribusi', [
            'user' => $user,
            'isContributor' => $user->isAuthor(),
            'application' => $user->contributorApplications()->latest('id')->first(),
            'courses' => Course::orderBy('code')->get(['id', 'code', 'name']),
            'approvedCourses' => $user->isAdmin() ? null : $user->contributorCourses()->orderBy('code')->get(),
            'open' => Contributor::open(),
            'terms' => Contributor::terms(),
            'termsVersion' => Contributor::termsVersion(),
            'statements' => self::STATEMENTS,
        ]);
    }

    public function apply(Request $request)
    {
        $user = $request->user();
        abort_if($user->isAuthor(), 409, 'Anda sudah kontributor.');
        if (! Contributor::open()) {
            return back()->withErrors(['course_ids' => 'Pendaftaran kontributor belum dibuka.']);
        }
        if ($user->contributorApplications()->where('status', 'submitted')->exists()) {
            return back()->withErrors(['course_ids' => 'Permohonan Anda masih ditinjau admin.']);
        }
        $rules = ['course_ids' => ['required', 'array', 'min:1', 'max:20'], 'course_ids.*' => ['integer', 'exists:courses,id']];
        foreach (array_keys(self::STATEMENTS) as $k) {
            $rules["s_$k"] = ['accepted'];
        }
        $data = $request->validate($rules, [
            'course_ids.required' => 'Pilih minimal satu mata kuliah.',
            's_*.accepted' => 'Semua pernyataan wajib dicentang.',
        ]);
        ContributorApplication::create([
            'user_id' => $user->id, 'status' => 'submitted', 'statement_version' => Contributor::termsVersion(),
            'course_ids' => array_values(array_unique(array_map('intval', $data['course_ids']))),
        ]);
        Contributor::acceptTerms($user);

        return redirect('/kontribusi')->with('status', 'Permohonan terkirim. Admin akan meninjaunya.');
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
            'accepted' => Contributor::hasAcceptedTerms($user),
            'terms' => Contributor::terms(),
            'termsVersion' => Contributor::termsVersion(),
            'guide' => Contributor::guide(),
        ]);
    }

    public function acceptTerms(Request $request)
    {
        abort_unless($request->user()->isAuthor(), 403);
        $request->validate(['agree' => ['accepted']], ['agree.accepted' => 'Centang persetujuan syarat kontribusi.']);
        Contributor::acceptTerms($request->user());

        return redirect('/kontribusi/ekstensi')->with('status', 'Syarat disetujui. Silakan unduh ekstensi.');
    }

    public function download(Request $request, string $version)
    {
        $user = $request->user();
        abort_unless($user->isAuthor(), 403);
        $release = ExtensionRelease::where('version', $version)->firstOrFail();
        abort_if($release->isRevoked(), 410, 'Versi ini sudah ditarik. Unduh versi terbaru.');
        if (! Contributor::hasAcceptedTerms($user)) {
            return redirect('/kontribusi/ekstensi')->withErrors(['agree' => 'Setujui syarat kontribusi versi terbaru sebelum mengunduh.']);
        }
        abort_unless(Storage::disk('local')->exists($release->file_path), 404);
        ExtensionDownload::create(['user_id' => $user->id, 'release_id' => $release->id]);

        return Storage::disk('local')->download($release->file_path, "ut-modul-loader-{$release->version}.zip", ['Content-Type' => 'application/zip']);
    }
}
