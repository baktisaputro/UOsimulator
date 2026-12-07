<?php

namespace App\Http\Controllers;

use App\Models\Referral;
use App\Support\Referrals;
use Illuminate\Http\Request;

/** PRD §4.8: tautan undangan, halaman Undang teman, dan kode dari profil. */
class ReferralController extends Controller
{
    /** /r/KODE → simpan sementara di sesi first-party lalu ke pendaftaran. Kode tidak divalidasi di sini (pesan generik saat daftar). */
    public function link(Request $request, string $code)
    {
        $code = Referrals::normalize($code);
        if ($request->user()) {
            return redirect('/');
        }
        self::remember($request, $code);

        return redirect('/daftar?ref='.urlencode($code));
    }

    public static function remember(Request $request, string $code): void
    {
        if ($code !== '') {
            $request->session()->put('ref', ['code' => mb_substr($code, 0, 32), 'at' => now()->timestamp]);
        }
    }

    /** Kode dari sesi bila belum lewat batas waktu. */
    public static function remembered(Request $request): ?string
    {
        $r = $request->session()->get('ref');
        if (! $r || now()->timestamp - ($r['at'] ?? 0) > config('afiliasi.session_minutes') * 60) {
            return null;
        }

        return $r['code'];
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $code = Referrals::personalCode($u);

        return view('undang', ['code' => $code, 'link' => url('/r/'.$code->code), 'count' => Referrals::invitedCount($u), 'active' => $code->active]);
    }

    /** Masukkan kode dari profil: sekali, dalam jendela waktu, hanya bila belum punya pengundang. */
    public function claim(Request $request)
    {
        $request->validate(['ref' => ['required', 'string', 'max:32']]);
        $u = $request->user();
        if (! Referrals::profileWindowOpen($u)) {
            return back()->withErrors(['ref' => 'Kode undangan hanya bisa dimasukkan sekali dalam '.config('afiliasi.profile_window_days').' hari sejak mendaftar.']);
        }
        $err = Referrals::attach($u, $request->input('ref'), 'profile');

        return $err ? back()->withErrors(['ref' => $err])->withInput() : back()->with('status', 'Kode undangan tercatat. Terima kasih.');
    }

    public static function profileInfo(\App\Models\User $u): array
    {
        $r = Referral::where('invitee_id', $u->id)->where('status', 'active')->with('code')->first();

        return ['referral' => $r, 'referralLabel' => $r?->code?->type === 'campaign' ? $r->code->label : null, 'canClaim' => Referrals::profileWindowOpen($u)];
    }
}
