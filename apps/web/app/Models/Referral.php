<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['attributed_at' => 'datetime', 'voided_at' => 'datetime'];

    public const VIA = ['link' => 'Tautan', 'form' => 'Kolom pendaftaran', 'profile' => 'Profil', 'admin' => 'Admin'];

    public function invitee(): BelongsTo { return $this->belongsTo(User::class, 'invitee_id'); }

    public function inviter(): BelongsTo { return $this->belongsTo(User::class, 'inviter_id'); }

    public function code(): BelongsTo { return $this->belongsTo(ReferralCode::class, 'code_id'); }
}
