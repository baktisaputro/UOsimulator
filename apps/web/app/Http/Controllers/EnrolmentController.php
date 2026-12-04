<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class EnrolmentController extends Controller
{
    public function edit(Request $request)
    {
        return view('enrolment', [
            'courses' => Course::where('is_active', true)->orderBy('code')->withCount(['questions' => fn ($q) => $q->where('status', 'published')])->get(),
            'mine' => $request->user()->courses()->pluck('courses.id')->all(),
        ]);
    }

    public function update(Request $request)
    {
        $ids = $request->validate(['courses' => ['array'], 'courses.*' => ['integer']])['courses'] ?? [];
        $valid = Course::where('is_active', true)->whereIn('id', $ids)->pluck('id');
        $request->user()->courses()->sync($valid);

        return redirect('/')->with('status', 'Mata kuliah diperbarui.');
    }
}
