<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Permohonan kontributor (PRD §4.5). Isian dipotret saat diajukan. */
class ContributorApplication extends Model
{
    public const STATUSES = [
        'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak',
        'waitlisted' => 'Daftar tunggu', 'revoked' => 'Dicabut',
    ];

    public const COLORS = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'waitlisted' => 'info', 'revoked' => 'gray'];

    protected $guarded = ['id'];

    protected $casts = [
        'allow_recontact' => 'boolean', 'semester' => 'integer',
        'recontact_consented_at' => 'datetime', 'contact_purged_at' => 'datetime',
        'accepted_at' => 'datetime', 'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** MK yang diusulkan pemohon (opsional). */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'contributor_application_courses', 'application_id');
    }

    public function programLabel(): string
    {
        return $this->program?->name ?? ($this->program_other ? 'Lainnya: '.$this->program_other : '—');
    }

    /** Undangan lewat kontak hanya untuk pemohon yang mengizinkan dan kontaknya masih ada. */
    public function canBeInvited(): bool
    {
        return $this->allow_recontact && ! $this->contact_purged_at && ($this->contact_email || $this->whatsapp);
    }
}
