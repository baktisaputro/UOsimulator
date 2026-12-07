<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Satu baris buku besar poin (PRD §4.6). Hanya ditambah: mengubah atau menghapus baris ditolak. */
class PointEntry extends Model
{
    public const REASONS = [
        'soal_terbit' => 'Soal terbit',
        'bonus_kualitas' => 'Bonus kualitas',
        'soal_ditarik' => 'Soal ditarik',
        'penyesuaian_admin' => 'Penyesuaian admin',
        'penukaran' => 'Penukaran',
    ];

    public const UPDATED_AT = null;

    protected $table = 'point_ledger';

    protected $guarded = ['id'];

    protected $casts = ['available_at' => 'datetime', 'created_at' => 'datetime', 'delta' => 'integer'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Buku besar poin hanya bisa ditambah; buat baris koreksi.'));
        static::deleting(fn () => throw new LogicException('Buku besar poin hanya bisa ditambah; buat baris koreksi.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function isPending(): bool
    {
        return $this->available_at->isFuture();
    }
}
