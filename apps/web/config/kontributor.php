<?php

/** PRD §4.5: kontributor, S&K, Perjanjian Kontributor, notifikasi, retensi kontak, papan peluang. */
return [
    // Naikkan versi setiap kali isi teks berubah. Perjanjian versi baru wajib disetujui ulang sebelum
    // kontributor mengajukan soal atau mengunduh ekstensi.
    'tos_version' => '2026-12-08',
    'agreement_version' => '2026-12-09',

    // Sumbernya docs/ di root repo; deploy/build.sh menyalinnya ke resources/kontributor/ (lihat App\Support\Contributor::doc).
    'tos_file' => 'syarat-ketentuan.md',
    'agreement_file' => 'perjanjian-kontributor.md',
    'guide_file' => 'panduan-kontributor.md',

    // Selama Perjanjian masih memuat penanda ini, formulir kontributor belum dibuka.
    'unfilled_marker' => '[[PERLU DIISI',

    // Verifikasi email & email notifikasi butuh SMTP produksi. Mati sampai MAIL_* diisi dan sakelar dinyalakan.
    'verify_email' => (bool) env('UO_VERIFY_EMAIL', false),
    'send_mail' => (bool) env('UO_SEND_MAIL', false),
    'admin_mail' => (bool) env('UO_ADMIN_MAIL', false), // email ke admin saat permohonan masuk (bawaan mati)

    // Retensi kontak pemohon (hari) dan masa berlaku izin dihubungi lagi (bulan).
    'contact_retention_days' => 90,
    'recontact_valid_months' => 12,

    // Papan peluang: angka permintaan baru ditampilkan bila >= ambang ini.
    'opportunity_threshold' => (int) env('UO_OPPORTUNITY_THRESHOLD', 3),

    'extension_dir' => 'extensions',
];
