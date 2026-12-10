<?php

namespace App\Http\Controllers;

use App\Support\Contributor;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/** Akun UO Simulator, terpisah dari akun UT. Tidak pernah meminta kredensial UT (PRD §5.1). */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        // Akun panel ber-2FA tidak boleh masuk lewat sini: halaman ini tidak memeriksa kode 2FA (celah: lewat /masuk
        // admin ber-2FA bisa langsung membuka panel tanpa kode). Kata sandi diperiksa dulu tanpa membuat sesi.
        if (Auth::validate($cred) && \App\Support\Landing::needsPanelChallenge(Auth::getLastAttempted())) {
            return back()->withErrors(['email' => 'Akun ini memakai verifikasi dua langkah (2FA). Lanjutkan di halaman verifikasi agar kode 2FA Anda diperiksa.'])
                ->with('mfa_login', true)->onlyInput('email', 'fragmen');
        }
        if (! Auth::attempt($cred, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email', 'fragmen');
        }
        $request->session()->regenerate();

        // Admin ke panel; penyusun & mahasiswa ke beranda simulator. Tujuan yang diminta tetap dihormati (lihat Landing).
        return redirect(\App\Support\Landing::afterLogin($request, \App\Support\Landing::fragment($request->input('fragmen'))));
    }

    public function showRegister(Request $request)
    {
        $mk = Course::where('is_active', true)->where('code', (string) $request->query('mk'))->first();

        $ready = $mk && $mk->questions()->where('status', \App\Models\Question::PUBLISHED)->exists();

        // PRD §4.8: kode dari ?ref= diingat di sesi first-party; kolom tetap bisa diubah atau dikosongkan.
        if ($request->filled('ref')) {
            ReferralController::remember($request, \App\Support\Referrals::normalize($request->query('ref')));
        }

        return view('auth.register', ['mk' => $mk, 'mkReady' => $ready, 'ref' => ReferralController::remembered($request)]);
    }

    /** Aturan dan pesan validasi pendaftaran: sama untuk situs (/daftar) dan API v1 (/api/v1/daftar). */
    public static function registerRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', SecurityController::passwordRule()],
            'accept_tos' => ['accepted'],
            'ref' => ['nullable', 'string', 'max:32'],
        ];
    }

    public static function registerMessages(): array
    {
        return [
            'accept_tos.accepted' => 'Setujui Syarat & Ketentuan untuk mendaftar.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.uncompromised' => 'Password ini pernah bocor di situs lain. Pilih password lain.',
        ];
    }

    /**
     * Buat akun dari data tervalidasi: persetujuan S&K, verifikasi email, MK dari landing, atribusi undangan.
     *
     * @return array{0: User, 1: ?string} akun dan pesan undangan (null bila tanpa kode)
     */
    public static function createAccount(array $data, ?string $mkCode, string $refVia): array
    {
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->forceFill(['terms_accepted_version' => Contributor::tosVersion(), 'terms_accepted_at' => now()])->save();
        if (config('kontributor.verify_email')) {
            $user->sendEmailVerificationNotification();
        }
        // MK yang dipilih di landing page langsung diikuti; pilihan lain tetap bisa ditambah di halaman berikutnya.
        if ($mk = Course::where('is_active', true)->where('code', (string) $mkCode)->first()) {
            $user->courses()->attach($mk);
        }
        // Atribusi undangan: kode yang tidak berlaku tidak menggagalkan pendaftaran (PRD §4.8).
        $refMsg = null;
        $ref = \App\Support\Referrals::normalize($data['ref'] ?? '');
        if ($ref !== '') {
            $err = \App\Support\Referrals::attach($user, $ref, $refVia);
            $refMsg = $err ? "$err Akun Anda tetap dibuat, tanpa kode undangan." : 'Anda bergabung lewat undangan.';
        }

        return [$user, $refMsg];
    }

    public function register(Request $request)
    {
        $data = $request->validate(self::registerRules(), self::registerMessages());
        $ref = \App\Support\Referrals::normalize($data['ref'] ?? '');
        $via = $ref !== '' && ReferralController::remembered($request) === $ref ? 'link' : 'form';
        [$user, $refMsg] = self::createAccount($data, $request->input('mk'), $via);
        $request->session()->forget('ref');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/profil')->with('status', $refMsg);
    }

    public function verifyNotice(Request $request)
    {
        return view('auth.verify', ['user' => $request->user(), 'enabled' => (bool) config('kontributor.verify_email')]);
    }

    public function verify(Request $request, string $id, string $hash)
    {
        $user = $request->user();
        abort_unless((string) $user->getKey() === $id && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        $user->markEmailAsVerified();

        return redirect('/kontribusi')->with('status', 'Email terverifikasi.');
    }

    public function resendVerification(Request $request)
    {
        if (config('kontributor.verify_email') && ! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Tautan verifikasi dikirim ke '.$request->user()->email.'.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/masuk');
    }
}
