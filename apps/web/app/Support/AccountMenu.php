<?php

namespace App\Support;

use App\Models\User;

/**
 * Satu-satunya sumber isi dan urutan menu akun (avatar). Dipakai halaman situs (layout.blade.php) dan simulator
 * (window.UO_API.menu), agar urutannya selalu sama di mana pun pengguna membuka menu.
 * 'nav' = juga tampil sebagai tautan header di layar lebar; di menu hanya tampil di HP.
 */
class AccountMenu
{
    /** @return list<array{label:string, href:string, nav:bool}> */
    public static function items(User $user): array
    {
        return array_values(array_filter([
            ['label' => 'Beranda simulator', 'href' => url('/'), 'nav' => false],
            ['label' => 'Pilih mata kuliah', 'href' => url('/mata-kuliah'), 'nav' => true],
            ['label' => 'Profil', 'href' => url('/profil'), 'nav' => true],
            ['label' => 'Kontribusi soal', 'href' => url('/kontribusi'), 'nav' => true],
            ['label' => 'Undang teman', 'href' => url('/undang'), 'nav' => false],
            ['label' => 'Pengaturan pemberitahuan', 'href' => url('/pengaturan/notifikasi'), 'nav' => false],
            ['label' => 'Ganti kata sandi', 'href' => url('/pengaturan/kata-sandi'), 'nav' => false],
            $user->isAuthor() ? ['label' => 'Panel admin', 'href' => url('/admin'), 'nav' => false] : null,
        ]));
    }
}
