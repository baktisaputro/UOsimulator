<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan unduhan ekstensi: siapa, versi apa, kapan. Tidak memuat apa pun tentang aktivitas membaca modul. */
class ExtensionDownload extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(ExtensionRelease::class, 'release_id');
    }
}
