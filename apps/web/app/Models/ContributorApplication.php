<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContributorApplication extends Model
{
    public const STATUSES = ['submitted' => 'Diajukan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

    protected $guarded = ['id'];

    protected $casts = ['course_ids' => 'array', 'reviewed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function courses()
    {
        return Course::whereIn('id', $this->course_ids ?? [])->orderBy('code')->get();
    }
}
