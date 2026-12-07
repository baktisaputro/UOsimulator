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
        if (! Auth::attempt($cred, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        // Admin & penyusun langsung ke panel; mahasiswa ke simulator. Tujuan lain yang diminta (mis. /admin/questions) tetap dihormati.
        $home = Auth::user()->isAuthor() ? '/admin' : '/';
        $intended = $request->session()->pull('url.intended');
        $path = $intended ? (parse_url($intended, PHP_URL_PATH) ?: '/') : '/';

        // Tujuan di /admin hanya untuk admin & penyusun; mahasiswa selalu ke simulator.
        if ($path === '/' || (str_starts_with($path, '/admin') && ! Auth::user()->isAuthor())) {
            return redirect($home);
        }

        return redirect($intended);
    }

    public function showRegister(Request $request)
    {
        $mk = Course::where('is_active', true)->where('code', (string) $request->query('mk'))->first();

        $ready = $mk && $mk->questions()->where('status', \App\Models\Question::PUBLISHED)->exists();

        return view('auth.register', ['mk' => $mk, 'mkReady' => $ready]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'accept_tos' => ['accepted'],
        ], [
            'accept_tos.accepted' => 'Setujui Syarat & Ketentuan untuk mendaftar.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->forceFill(['terms_accepted_version' => Contributor::tosVersion(), 'terms_accepted_at' => now()])->save();
        if (config('kontributor.verify_email')) {
            $user->sendEmailVerificationNotification();
        }
        // MK yang dipilih di landing page langsung diikuti; pilihan lain tetap bisa ditambah di halaman berikutnya.
        if ($mk = Course::where('is_active', true)->where('code', (string) $request->input('mk'))->first()) {
            $user->courses()->attach($mk);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/profil');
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
