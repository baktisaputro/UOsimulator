<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Satu aturan tujuan setelah login, untuk login situs (/masuk) dan login panel (/admin/login):
 * - admin -> panel admin;
 * - penyusun & mahasiswa -> beranda simulator (fitur kontributor ada di satu pintu: menu Kontribusi);
 * - tujuan yang diminta (url.intended) tetap dihormati, kecuali /admin untuk yang bukan penyusun/admin.
 */
class Landing
{
    public static function home(User $user): string
    {
        return $user->isAdmin() ? '/admin' : '/';
    }

    /** Bagian halaman (#unduh, #pemecahan-masalah) dari tautan sebelum login. Hanya slug pendek; selain itu diabaikan. */
    public static function fragment(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $v) ? $v : null;
    }

    public static function afterLogin(Request $request, ?string $fragment = null): string
    {
        $user = $request->user();
        $intended = $request->session()->pull('url.intended');
        $path = $intended ? (parse_url($intended, PHP_URL_PATH) ?: '/') : '/';
        // Tujuan otomatis ke beranda panel (bukan halaman tertentu) dari login panel = pakai tujuan bawaan peran.
        if ($path === '/' || $path === '/admin' || (str_starts_with($path, '/admin') && ! $user->isAuthor())) {
            return self::home($user);
        }

        // Peramban tidak mengirim #bagian ke server, jadi tujuan tersimpan tanpa itu; formulir /masuk mengirimnya terpisah.
        return $fragment && ! str_contains($intended, '#') ? $intended.'#'.$fragment : $intended;
    }

    /** Akun panel dengan 2FA aktif wajib login lewat halaman panel, yang memeriksa kode 2FA. */
    public static function needsPanelChallenge(User $user): bool
    {
        return $user->isAuthor() && filled($user->getAppAuthenticationSecret());
    }
}
