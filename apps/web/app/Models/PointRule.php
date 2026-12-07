<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Aturan poin berversi (PRD §4.6). Mengubah nilai = membuat baris baru; baris lama tetap sebagai riwayat. */
class PointRule extends Model
{
    public const KINDS = [
        'soal_terbit' => 'Poin soal terbit',
        'tunda_hari' => 'Masa tunda (hari)',
        'batas_harian' => 'Batas poin per hari',
        'batas_mingguan' => 'Batas poin per minggu',
    ];

    protected $guarded = ['id'];

    protected $casts = ['effective_from' => 'datetime', 'active' => 'boolean', 'points' => 'integer'];

    /** Nilai yang berlaku sekarang: baris aktif terbaru dengan effective_from <= sekarang. */
    public static function value(string $reason, ?string $type = null, int $default = 0): int
    {
        return static::where('reason', $reason)->where('question_type', $type)->where('active', true)
            ->where('effective_from', '<=', now())->orderByDesc('effective_from')->orderByDesc('id')->value('points') ?? $default;
    }
}
