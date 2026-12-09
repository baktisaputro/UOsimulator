<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Kunci sambungan ekstensi untuk mengirim soal ke akun kontributor.
 * Token mentah hanya dikirim sekali ke ekstensi; server menyimpan hash SHA-256-nya.
 */
class ExtensionToken extends Model
{
    public const DAYS = 90;

    public const MAX_ACTIVE = 5;

    protected $guarded = ['id'];

    protected $casts = ['last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array{0: self, 1: string} model dan token mentah */
    public static function issue(User $user, ?string $label = null): array
    {
        $raw = 'uoe_'.Str::random(48);
        // Batasi jumlah sambungan aktif: yang paling lama dicabut.
        self::active()->where('user_id', $user->id)->orderByDesc('id')->skip(self::MAX_ACTIVE - 1)->take(100)->get()
            ->each(fn (self $t) => $t->update(['revoked_at' => now()]));
        $token = self::create([
            'user_id' => $user->id, 'token_hash' => hash('sha256', $raw),
            'label' => $label ? Str::limit($label, 76) : null, 'expires_at' => now()->addDays(self::DAYS),
        ]);

        return [$token, $raw];
    }

    public static function findActive(string $raw): ?self
    {
        if (! str_starts_with($raw, 'uoe_') || strlen($raw) > 100) {
            return null;
        }

        return self::active()->where('token_hash', hash('sha256', $raw))->first();
    }

    public function scopeActive($q)
    {
        return $q->whereNull('revoked_at')->where('expires_at', '>', now());
    }
}
