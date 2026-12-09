<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Question;
use App\Support\Contributor;
use App\Support\QuestionSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** API untuk ekstensi yang sudah disambungkan ke akun kontributor (Bearer token, tanpa sesi). */
class ExtensionApiController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $courses = $user->isAdmin() ? null : $user->contributorCourses()->orderBy('code')->get(['courses.code', 'courses.name']);

        return response()->json([
            'ok' => true,
            'name' => $user->name,
            'agreement' => Contributor::hasAcceptedAgreement($user) || $user->isAdmin(),
            'courses' => $courses?->map(fn ($c) => ['code' => $c->code, 'name' => $c->name])->values(),
            'types' => Question::TYPES,
            'expires_at' => $request->attributes->get('extension_token')->expires_at->toIso8601String(),
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        $user = $request->user();
        if (strlen($request->getContent()) > 1024 * 1024) {
            return $this->fail('Kiriman terlalu besar (maks. 1 MB). Kirim per bagian.', 413);
        }
        if (! $user->isAdmin() && ! Contributor::hasAcceptedAgreement($user)) {
            return $this->fail('Setujui Perjanjian Kontributor versi terbaru dulu di halaman Kontribusi, lalu kirim ulang.', 403, 'perjanjian');
        }
        $data = $request->json()->all();
        $questions = $data['questions'] ?? null;
        if (! is_array($questions) || ! array_is_list($questions) || ! $questions) {
            return $this->fail('Tidak ada soal yang bisa dibaca. Pastikan isinya berupa daftar soal di "questions".');
        }
        if (count($questions) > QuestionSubmission::MAX_QUESTIONS) {
            return $this->fail('Terlalu banyak soal dalam satu kiriman (maks. '.QuestionSubmission::MAX_QUESTIONS.').', 413);
        }
        $course = is_string($data['code'] ?? null) ? Course::where('code', strtoupper(trim($data['code'])))->first() : null;
        if (! $course) {
            return $this->fail('Mata kuliah tidak ditemukan. Pilih mata kuliah di ekstensi atau isi "code", mis. "EKMA4483".');
        }
        if (! $user->canContributeTo($course->id)) {
            return $this->fail("Anda belum disetujui untuk menyusun soal {$course->code}. Ajukan Permintaan Tambah MK di halaman Kontribusi.", 403);
        }

        return response()->json(['ok' => true] + QuestionSubmission::submit($user, $course, $questions, (bool) ($data['review'] ?? false)) + [
            'panel' => url('/admin/questions'),
        ]);
    }

    public function disconnect(Request $request): JsonResponse
    {
        $request->attributes->get('extension_token')->update(['revoked_at' => now()]);

        return response()->json(['ok' => true]);
    }

    private function fail(string $message, int $status = 422, string $error = 'kiriman'): JsonResponse
    {
        return response()->json(['ok' => false, 'error' => $error, 'message' => $message], $status);
    }
}
