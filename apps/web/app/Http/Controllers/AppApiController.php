<?php

namespace App\Http\Controllers;

use App\Models\AppToken;
use App\Models\Course;
use App\Models\User;
use App\Support\Recommender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * API v1 untuk aplikasi (docs/migrasi-nsh.md §4): masuk/daftar/keluar dengan token, akun, perangkat, mata kuliah.
 * Data simulator (bootstrap, bank, attempts, active, favorit, pemberitahuan) memakai SimulatorController yang sama
 * dengan web, sehingga bentuk respons identik dan logika uo-core bisa dipakai bersama.
 */
class AppApiController extends Controller
{
    private function issued(User $user, Request $request, int $status = 200, ?string $note = null)
    {
        [$t, $raw] = AppToken::issue($user, (string) $request->input('device'));

        return response()->json([
            'ok' => true, 'token' => $raw, 'expires_at' => $t->expires_at->toIso8601String(),
            'user' => $this->account($user), 'note' => $note,
        ], $status)->header('Cache-Control', 'no-store');
    }

    private function account(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role,
            'program_id' => $u->program_id, 'semester' => $u->semester, 'email_verified' => (bool) $u->email_verified_at];
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'device' => ['nullable', 'string', 'max:80']]);
        $cred = ['email' => $cred['email'], 'password' => $cred['password']];
        if (! Auth::validate($cred)) {
            return response()->json(['ok' => false, 'error' => 'kredensial', 'message' => 'Email atau password salah.'], 422);
        }
        $user = Auth::getLastAttempted();
        // Sama dengan /masuk: akun panel ber-2FA tidak boleh masuk tanpa kode 2FA.
        if (\App\Support\Landing::needsPanelChallenge($user)) {
            return response()->json(['ok' => false, 'error' => 'mfa', 'message' => 'Akun ini memakai verifikasi dua langkah (2FA). Masuk lewat situs web.'], 403);
        }

        return $this->issued($user, $request);
    }

    public function register(Request $request)
    {
        $data = $request->validate(AuthController::registerRules() + ['device' => ['nullable', 'string', 'max:80'], 'mk' => ['nullable', 'string', 'max:20']], AuthController::registerMessages());
        [$user, $refMsg] = AuthController::createAccount($data, $data['mk'] ?? null, 'form');

        return $this->issued($user, $request, 201, $refMsg);
    }

    public function logout(Request $request)
    {
        $request->attributes->get('app_token')->update(['revoked_at' => now()]);

        return response()->noContent();
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->account($request->user())]);
    }

    public function devices(Request $request)
    {
        $cur = $request->attributes->get('app_token');

        return response()->json(['devices' => AppToken::active()->where('user_id', $request->user()->id)->orderByDesc('last_used_at')->get()
            ->map(fn (AppToken $t) => ['id' => $t->id, 'label' => $t->label, 'current' => $t->is($cur),
                'last_used_at' => $t->last_used_at?->toIso8601String(), 'created_at' => $t->created_at->toIso8601String()])]);
    }

    public function revokeDevice(Request $request, int $id)
    {
        AppToken::active()->where('user_id', $request->user()->id)->whereKey($id)->firstOrFail()->update(['revoked_at' => now()]);

        return response()->noContent();
    }

    public function courses(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'programReady' => Recommender::programHasBank($user),
            'courses' => Recommender::for($user)->map(fn ($r) => [
                'id' => $r['course']->id, 'code' => $r['course']->code, 'name' => $r['course']->name,
                'group' => $r['group'], 'semester' => $r['semester'], 'ready' => $r['ready'],
            ])->values(),
            'mine' => $user->courses()->pluck('courses.id')->map(fn ($v) => (int) $v)->all(),
        ]);
    }

    public function updateCourses(Request $request)
    {
        $ids = $request->validate(['courses' => ['present', 'array', 'max:60'], 'courses.*' => ['integer']])['courses'];
        $request->user()->courses()->sync(Course::where('is_active', true)->whereIn('id', $ids)->pluck('id'));

        return $this->courses($request);
    }
}
