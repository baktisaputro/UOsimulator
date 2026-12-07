<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralCode extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['expires_at' => 'datetime', 'active' => 'boolean'];

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }

    public function referrals(): HasMany { return $this->hasMany(Referral::class, 'code_id'); }

    /** Alasan kode tidak bisa dipakai, atau null bila bisa. */
    public function unusableReason(): ?string
    {
        return match (true) {
            ! $this->active => 'nonaktif',
            $this->expires_at && $this->expires_at->isPast() => 'kedaluwarsa',
            $this->max_uses !== null && $this->referrals()->where('status', 'active')->count() >= $this->max_uses => 'kuota habis',
            default => null,
        };
    }
}
