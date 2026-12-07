<?php

namespace App\Http\Controllers;

use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** PRD §4.9 E: ganti kata sandi (butuh kata sandi saat ini, mencabut sesi lain), dan statistik ajakan (agregat). */
class SecurityController extends Controller
{
    public static function passwordRule(): Password
    {
        $r = Password::min(8);

        return config('simulator.pwned_check') ? $r->uncompromised() : $r;
    }

    public function edit()
    {
        return view('kata-sandi');
    }

    public function update(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', self::passwordRule(), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.uncompromised' => 'Kata sandi ini pernah bocor di situs lain. Pilih kata sandi lain.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);
        $u = $request->user();
        $u->forceFill(['password' => $request->input('password'), 'remember_token' => Str::random(60)])->save();
        // Cabut semua sesi lain: hash kata sandi di sesi lain tidak lagi cocok (AuthenticateSession), sesi basis data dihapus.
        Auth::logoutOtherDevices($request->input('password'));
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $u->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        $request->session()->regenerate();
        Notifier::send($u, 'akun.kata_sandi_diganti');

        return back()->with('status', 'Kata sandi diganti. Perangkat lain sudah dikeluarkan.');
    }

    /** Penghitung agregat ajakan per penempatan (tanpa identitas pengguna, tanpa IP). */
    public function invitePing(Request $request)
    {
        $d = $request->validate(['p' => ['required', 'in:hasil,beranda,undang'], 'e' => ['required', 'in:tampil,bagikan,salin,tutup']]);
        DB::table('invite_prompt_stats')->upsert([['day' => now()->toDateString(), 'placement' => $d['p'], 'event' => $d['e'], 'n' => 1]],
            ['day', 'placement', 'event'], ['n' => DB::raw('n + 1')]);

        return response()->noContent();
    }
}
