<?php

namespace App\Http\Controllers;

use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Profil pengguna (PRD §4.4): program studi & semester, hanya untuk mengurutkan rekomendasi.
 * Tidak mengubah enrolment. Semua opsional; boleh dilewati lalu diisi nanti.
 */
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile', [
            'user' => $request->user(),
            'programs' => Program::where('is_active', true)->orderBy('faculty')->orderBy('name')->get()->groupBy(fn ($p) => $p->faculty ?: 'Lainnya'),
            'onboarding' => ! $request->user()->profiled_at,
            ...ReferralController::profileInfo($request->user()),
            'devices' => \App\Models\AppToken::active()->where('user_id', $request->user()->id)->orderByDesc('last_used_at')->get(),
        ]);
    }

    /** Profil > Perangkat: cabut token aplikasi (docs/migrasi-nsh.md §4). */
    public function revokeDevice(Request $request, int $id)
    {
        \App\Models\AppToken::active()->where('user_id', $request->user()->id)->whereKey($id)->firstOrFail()->update(['revoked_at' => now()]);

        return redirect('/profil#perangkat')->with('status', 'Perangkat dikeluarkan. Aplikasi di perangkat itu perlu masuk lagi.');
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $onboarding = ! $user->profiled_at;
        if ($request->boolean('skip')) {
            $user->forceFill(['profiled_at' => now()])->save();
        } else {
            $data = $request->validate([
                'program_id' => ['nullable', 'integer', Rule::exists('programs', 'id')->where('is_active', true)],
                'semester' => ['nullable', 'integer', 'between:1,14'],
            ], ['program_id.exists' => 'Program studi tidak dikenal.', 'semester.between' => 'Semester harus 1–14.']);
            $user->forceFill(['program_id' => $data['program_id'] ?? null, 'semester' => $data['semester'] ?? null, 'profiled_at' => now()])->save();
        }

        // PRD §4.14 C4: MK yang dipilih tamu lewat "Minta ditambahkan" (bank soal belum ada) dicatat sebagai permintaan.
        if ($onboarding && $user->program) {
            $user->courses()->whereDoesntHave('questions', fn ($q) => $q->where('status', \App\Models\Question::PUBLISHED))->get()
                ->each(fn ($c) => \App\Models\CourseRequest::record($user, $user->program, $c));
        }

        return $onboarding
            ? redirect('/mata-kuliah')
            : redirect('/mata-kuliah')->with('status', 'Profil diperbarui. Urutan rekomendasi menyesuaikan.');
    }
}
