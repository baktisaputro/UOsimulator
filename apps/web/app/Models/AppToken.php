<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Token akses API v1 (aplikasi, docs/migrasi-nsh.md §4). Token mentah hanya dikirim sekali saat masuk/daftar;
 * server menyimpan hash SHA-256-nya. Satu token = satu perangkat (device_id sendiri, padanan cookie uo_dev).
 * Mati bila: dicabut (keluar / Profil > Perangkat), kedaluwarsa, atau kata sandi akun diganti (PRD §4.9 E).
 */
class AppToken extends Model
{
    public const DAYS = 90;

    public const MAX_ACTIVE = 10;

    public const PREFIX = 'uoa_';

    protected $guarded = ['id'];

    protected $hidden = ['token_hash', 'pw_fp'];

    protected $casts = ['last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function passwordFingerprint(User $user): string
    {
        return hash('sha256', (string) $user->getAuthPassword());
    }

    /** @return array{0: self, 1: string} model dan token mentah */
    public static function issue(User $user, ?string $label = null): array
    {
        $raw = self::PREFIX.Str::random(48);
        self::active()->where('user_id', $user->id)->orderByDesc('id')->skip(self::MAX_ACTIVE - 1)->take(100)->get()
            ->each(fn (self $t) => $t->update(['revoked_at' => now()]));
        $label = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $label));
        $token = self::create([
            'user_id' => $user->id, 'token_hash' => hash('sha256', $raw), 'device_id' => Str::random(24),
            'label' => $label !== '' ? Str::limit($label, 76) : null, 'pw_fp' => self::passwordFingerprint($user),
            'expires_at' => now()->addDays(self::DAYS),
        ]);

        return [$token, $raw];
    }

    /** Token aktif yang sah untuk pemiliknya saat ini; token yang kata sandinya sudah diganti langsung dicabut. */
    public static function findActive(string $raw): ?self
    {
        if (! str_starts_with($raw, self::PREFIX) || strlen($raw) > 100) {
            return null;
        }
        $t = self::active()->with('user')->where('token_hash', hash('sha256', $raw))->first();
        if ($t && (! $t->user || ! hash_equals($t->pw_fp, self::passwordFingerprint($t->user)))) {
            $t->update(['revoked_at' => now()]);

            return null;
        }

        return $t;
    }

    public function scopeActive($q)
    {
        return $q->whereNull('revoked_at')->where('expires_at', '>', now());
    }
}
