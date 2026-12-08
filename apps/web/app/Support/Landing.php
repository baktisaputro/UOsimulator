<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Satu aturan tujuan setelah login, untuk login situs (/masuk) dan login panel (/admin/login):
 * - admin -> panel admin;
 * - penyusun & mahasiswa -> beranda simulator (penyusun punya tab Kontribusi + tautan Susun soal di menu);
 * - tujuan yang diminta (url.intended) tetap dihormati, kecuali /admin untuk yang bukan penyusun/admin.
 */
class Landing
{
    public static function home(User $user): string
    {
        return $user->isAdmin() ? '/admin' : '/';
    }

    public static function afterLogin(Request $request): string
    {
        $user = $request->user();
        $intended = $request->session()->pull('url.intended');
        $path = $intended ? (parse_url($intended, PHP_URL_PATH) ?: '/') : '/';
        // Tujuan otomatis ke beranda panel (bukan halaman tertentu) dari login panel = pakai tujuan bawaan peran.
        if ($path === '/' || $path === '/admin' || (str_starts_with($path, '/admin') && ! $user->isAuthor())) {
            return self::home($user);
        }

        return $intended;
    }

    /** Akun panel dengan 2FA aktif wajib login lewat halaman panel, yang memeriksa kode 2FA. */
    public static function needsPanelChallenge(User $user): bool
    {
        return $user->isAuthor() && filled($user->getAppAuthenticationSecret());
    }
}
