<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseRequest;
use App\Support\Recommender;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pilih MK yang sedang diambil (enrolment = gating akses simulasi), diurutkan menurut rekomendasi §4.4. */
class EnrolmentController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->load('program');

        return view('enrolment', [
            'user' => $user,
            'groups' => Recommender::for($user)->groupBy('group'),
            'mine' => $user->courses()->pluck('courses.id')->all(),
            'programReady' => Recommender::programHasBank($user),
            'requested' => $user->program_id
                ? CourseRequest::where('user_id', $user->id)->where('program_id', $user->program_id)->pluck('course_id')->map(fn ($v) => (int) $v)->all()
                : [],
        ]);
    }

    public function update(Request $request)
    {
        $ids = $request->validate(['courses' => ['array'], 'courses.*' => ['integer']])['courses'] ?? [];
        $valid = Course::where('is_active', true)->whereIn('id', $ids)->pluck('id');
        $request->user()->courses()->sync($valid);

        return redirect('/')->with('status', 'Mata kuliah diperbarui.');
    }

    /** "Beri tahu saya saat siap": untuk prodi (tanpa MK) atau MK tertentu. Sekali per pengguna + prodi + MK. */
    public function request(Request $request)
    {
        $user = $request->user();
        abort_unless($user->program_id, 422, 'Isi program studi dulu di profil.');
        $data = $request->validate(['course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')]]);
        CourseRequest::record($user, $user->program, isset($data['course_id']) ? Course::find($data['course_id']) : null);

        return redirect('/mata-kuliah')->with('status', 'Tercatat. Admin melihat permintaan ini untuk menentukan bank soal berikutnya.');
    }
}
