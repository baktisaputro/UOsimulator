<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Permintaan "beri tahu saya saat bank soal siap" (PRD §4.4). Satu per pengguna + prodi + MK. */
class CourseRequest extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public static function record(User $user, Program $program, ?Course $course = null): self
    {
        return self::firstOrCreate(
            ['dedupe_key' => "{$user->id}:{$program->id}:".($course?->id ?? 0)],
            ['user_id' => $user->id, 'program_id' => $program->id, 'course_id' => $course?->id],
        );
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function program(): BelongsTo { return $this->belongsTo(Program::class); }
    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
}
