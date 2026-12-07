<?php

namespace App\Support;

use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\UserNotice;
use Filament\Actions\Action as FilamentAction;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\DB;

/**
 * Satu pintu notifikasi (PRD §4.10). Semua fitur memanggil Notifier::send(); tidak ada mekanisme lain.
 * Menangani katalog tipe, preferensi pengguna, kategori wajib, penghapusan duplikat, pembatas laju, dan kedaluwarsa.
 */
class Notifier
{
    /**
     * Kirim notifikasi tipe $type ke $user. $params mengisi :placeholder di templat; $dedupe (opsional) mencegah
     * notifikasi yang sama terkirim dua kali dalam jendela dedupe. Mengembalikan false bila tidak dikirim.
     */
    public static function send(User $user, string $type, array $params = [], ?string $url = null, ?string $dedupe = null, bool $allowMail = true): bool
    {
        $t = self::type($type);
        $cat = $t['category'];
        if (! self::wants($user, $cat, 'in_app')) {
            return false;
        }
        $key = $dedupe !== null ? mb_substr($type.':'.$dedupe, 0, 120) : null;
        $q = DB::table('notifications')->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->id);
        if ($key && (clone $q)->where('dedupe_key', $key)->where('created_at', '>=', now()->subMinutes(config('notifikasi.dedupe_minutes')))->exists()) {
            return false;
        }
        $sameCat = array_keys(array_filter(config('notifikasi.types'), fn ($x) => $x['category'] === $cat));
        if ((clone $q)->whereIn('type_code', $sameCat)->where('created_at', '>=', now()->subHour())->count() >= config('notifikasi.per_hour')) {
            return false;
        }
        $user->notify(new UserNotice(
            self::fill($t['title'], $params), self::fill($t['body'], $params), $url ?? ($t['url'] ?? null),
            mail: $allowMail && self::wants($user, $cat, 'email'), typeCode: $type, priority: $t['priority'] ?? 'info',
            expiresAt: now()->addDays($t['ttl'] ?? 30), dedupeKey: $key,
        ));

        return true;
    }

    /** Lonceng Filament ke semua admin (notifikasi admin, PRD §4.10 komponen 6). */
    public static function admins(string $title, string $body, ?string $url = null, string $icon = 'heroicon-o-bell'): void
    {
        $n = FilamentNotification::make()->title($title)->body($body)->icon($icon);
        if ($url) {
            $n->actions([FilamentAction::make('view')->label('Tinjau')->url($url)]);
        }
        $n->sendToDatabase(User::where('role', 'admin')->get());
    }

    public static function type(string $code): array
    {
        $t = config('notifikasi.types')[$code] ?? null;
        abort_unless($t, 500, "Tipe notifikasi tidak dikenal: $code");

        return $t;
    }

    public static function isMandatory(string $category): bool
    {
        return (bool) config("notifikasi.categories.$category.mandatory", false);
    }

    /** Kategori yang ditampilkan di halaman pengaturan untuk pengguna ini. */
    public static function categoriesFor(User $u): array
    {
        return array_filter(config('notifikasi.categories'), fn ($c) => ! isset($c['roles']) || in_array($u->role, $c['roles'], true));
    }

    /**
     * Apakah pengguna mau menerima kategori ini di saluran tertentu. Wajib: dalam aplikasi selalu ya, email ya
     * (bila SMTP aktif). Opsional: dalam aplikasi bawaan ya, email bawaan tidak (opt-in).
     */
    public static function wants(User $u, string $category, string $channel): bool
    {
        if (self::isMandatory($category)) {
            return true;
        }
        $p = NotificationPreference::where('user_id', $u->id)->where('category', $category)->first();

        return $channel === 'email' ? (bool) $p?->email : ($p?->in_app ?? true);
    }

    private static function fill(string $tpl, array $params): string
    {
        foreach ($params as $k => $v) {
            $tpl = str_replace(':'.$k, (string) $v, $tpl);
        }

        return trim(preg_replace('/:[a-z_]+/', '', $tpl));
    }
}
