<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Jawaban anonim pertanyaan kemudahan setelah simulasi (PRD §4.12 D). */
class EaseRating extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['course_code', 'mode', 'score'];
}
