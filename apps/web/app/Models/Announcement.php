<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengumuman admin (PRD §4.10 komponen 5). Disajikan lewat kueri sesuai segmen, tanpa satu baris per pengguna.
 * segment: {"type": "all"} | {"type": "role", "roles": [...]} | {"type": "program", "ids": [...]}
 *        | {"type": "course", "ids": [...]} | {"type": "contributor"}
 */
class Announcement extends Model
{
    public const SEGMENTS = ['all' => 'Semua pengguna', 'role' => 'Per peran', 'program' => 'Per program studi', 'course' => 'Per MK yang diambil', 'contributor' => 'Kontributor'];

    protected $guarded = ['id'];

    protected $casts = ['segment' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function author(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function reads(): HasMany { return $this->hasMany(AnnouncementRead::class); }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /** Pengguna yang termasuk segmen (untuk pratinjau jumlah penerima). */
    public static function audience(array $segment): Builder
    {
        $q = User::query();
        $ids = array_map('intval', $segment['ids'] ?? []);

        return match ($segment['type'] ?? 'all') {
            'role' => $q->whereIn('role', $segment['roles'] ?? []),
            'program' => $q->whereIn('program_id', $ids),
            'course' => $q->whereHas('courses', fn ($c) => $c->whereIn('courses.id', $ids)),
            'contributor' => $q->whereIn('role', ['penyusun', 'admin']),
            default => $q,
        };
    }

    public function targets(User $u): bool
    {
        $s = $this->segment ?? [];
        $ids = array_map('intval', $s['ids'] ?? []);

        return match ($s['type'] ?? 'all') {
            'role' => in_array($u->role, $s['roles'] ?? [], true),
            'program' => in_array((int) $u->program_id, $ids, true),
            'course' => $u->courses()->whereIn('courses.id', $ids)->exists(),
            'contributor' => $u->isAuthor(),
            default => true,
        };
    }

    /** Pengumuman aktif untuk pengguna ini, beserta status baca/tutupnya. */
    public static function forUser(User $u)
    {
        $reads = AnnouncementRead::where('user_id', $u->id)->get()->keyBy('announcement_id');

        return static::active()->latest('id')->limit(50)->get()->filter(fn (self $a) => $a->targets($u))
            ->each(function (self $a) use ($reads) {
                $r = $reads->get($a->id);
                $a->setAttribute('read_at_user', $r?->read_at);
                $a->setAttribute('dismissed_at_user', $r?->dismissed_at);
            })->values();
    }
}
