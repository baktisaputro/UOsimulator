<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExtensionRelease extends Model
{
    public const STATUSES = ['latest' => 'Terbaru', 'available' => 'Tersedia', 'revoked' => 'Ditarik'];

    protected $guarded = ['id'];

    protected $casts = ['released_at' => 'datetime', 'size' => 'integer'];

    public function downloads(): HasMany
    {
        return $this->hasMany(ExtensionDownload::class, 'release_id');
    }

    public static function latest(): ?self
    {
        return static::where('status', 'latest')->first();
    }

    public function isRevoked(): bool
    {
        return $this->status === 'revoked';
    }

    /** Hanya satu rilis berstatus "terbaru". */
    protected static function booted(): void
    {
        static::saved(function (self $r) {
            if ($r->status === 'latest') {
                static::where('id', '!=', $r->id)->where('status', 'latest')->update(['status' => 'available']);
            }
        });
    }
}
