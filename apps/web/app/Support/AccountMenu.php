<?php

namespace App\Support;

use App\Models\User;

/**
 * Satu-satunya sumber isi dan urutan menu akun (avatar). Dipakai halaman situs (layout.blade.php) dan simulator
 * (window.UO_API.menu), agar urutannya selalu sama di mana pun pengguna membuka menu.
 * 'nav' = juga tampil sebagai tautan header (label 'short') di layar lebar; di menu hanya tampil di HP.
 */
class AccountMenu
{
    /** @return list<array{label:string, short?:string, href:string, nav:bool}> */
    public static function items(User $user): array
    {
        return array_values(array_filter([
            ['label' => 'Beranda simulator', 'href' => url('/'), 'nav' => false],
            ['label' => 'Pilih mata kuliah', 'short' => 'Mata kuliah', 'href' => url('/mata-kuliah'), 'nav' => true],
            ['label' => 'Profil', 'short' => 'Profil', 'href' => url('/profil'), 'nav' => true],
            ['label' => 'Kontribusi soal', 'short' => 'Kontribusi', 'href' => url('/kontribusi'), 'nav' => true],
            ['label' => 'Undang teman', 'href' => url('/undang'), 'nav' => false],
            ['label' => 'Pengaturan pemberitahuan', 'href' => url('/pengaturan/notifikasi'), 'nav' => false],
            ['label' => 'Ganti kata sandi', 'href' => url('/pengaturan/kata-sandi'), 'nav' => false],
            $user->isAuthor() ? ['label' => 'Unduh ekstensi', 'href' => url('/kontribusi/ekstensi'), 'nav' => false] : null,
            $user->isAdmin() ? ['label' => 'Panel admin', 'href' => url('/admin'), 'nav' => false] : null,
            $user->isAuthor() && ! $user->isAdmin() ? ['label' => 'Susun soal', 'href' => url('/admin/questions'), 'nav' => false] : null,
        ]));
    }
}
