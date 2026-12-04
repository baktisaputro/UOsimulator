<?php

namespace App\Http\Controllers;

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

        return view('auth.register', ['mk' => $mk]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);
        $user = User::create($data);
        // MK yang dipilih di landing page langsung diikuti; pilihan lain tetap bisa ditambah di halaman berikutnya.
        if ($mk = Course::where('is_active', true)->where('code', (string) $request->input('mk'))->first()) {
            $user->courses()->attach($mk);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/mata-kuliah');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/masuk');
    }
}
