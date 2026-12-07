<?php

/** PRD §4.5: syarat & panduan kontributor dibaca dari berkas markdown di repo (docs/). */
return [
    // Ubah setiap kali isi syarat berubah: kontributor wajib menyetujui ulang sebelum mengunduh ekstensi.
    'terms_version' => '2026-12-07',
    // Sumbernya docs/ di root repo; deploy/build.sh menyalinnya ke resources/kontributor/ (lihat App\Support\Contributor::doc).
    'terms_file' => 'syarat-kontributor.md',
    'guide_file' => 'panduan-kontributor.md',
    // Selama berkas syarat masih memuat penanda ini, pendaftaran kontributor belum dibuka.
    'unfilled_marker' => '[[PERLU DIISI',
    'extension_dir' => 'extensions',
];
