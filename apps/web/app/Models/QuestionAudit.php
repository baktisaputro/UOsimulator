<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionAudit extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'created' => 'Dibuat', 'updated' => 'Diubah', 'status' => 'Status', 'deleted' => 'Dihapus',
        'imported' => 'Diimpor', 'duplicated' => 'Diduplikat', 'kontributor' => 'Kontributor', 'poin' => 'Poin', 'pengumuman' => 'Pengumuman', 'afiliasi' => 'Afiliasi', 'keamanan' => 'Keamanan',
    ];

    /** Konteks yang diset sementara oleh proses massal (impor, duplikat) agar observer mencatat aksi yang tepat. */
    public static ?array $context = null;

    protected $guarded = ['id'];

    protected $casts = ['changes' => 'array', 'created_at' => 'datetime'];

    public static function within(array $context, callable $fn): mixed
    {
        $prev = self::$context;
        self::$context = $context;
        try {
            return $fn();
        } finally {
            self::$context = $prev;
        }
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** Ringkasan satu baris: "status: draft → published; body.exp diubah". */
    public function summary(): string
    {
        return collect($this->changes ?? [])->map(function ($v, $k) {
            [$a, $b] = $v + [null, null];
            $short = fn ($x) => is_scalar($x) || $x === null ? (string) ($x ?? '–') : null;

            return ($short($a) !== null && $short($b) !== null && mb_strlen($short($a).$short($b)) < 60)
                ? "{$k}: {$short($a)} → {$short($b)}" : "{$k} diubah";
        })->implode('; ');
    }
}
