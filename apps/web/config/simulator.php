<?php

return [
    // PRD §4.9 A: jumlah sesi latihan berjalan per akun (satu per perangkat); lewat batas → yang terlama dihapus.
    'max_active_sessions' => (int) env('UO_MAX_ACTIVE_SESSIONS', 3),

    // Batas percobaan masuk/daftar per IP per menit. Bawaan 6; hanya CI yang melonggarkannya (UO_AUTH_PER_MINUTE).
    'auth_per_minute' => (int) env('UO_AUTH_PER_MINUTE', 6),

    // PRD §4.9 B2: sinyal akun dipakai bersama (hanya angka dari device_id; tanpa IP/user agent). Dievaluasi harian.
    'sharing' => [
        'devices_7d' => (int) env('UO_SHARE_DEVICES', 4),     // perangkat berbeda yang aktif dalam 7 hari
        'overlaps_7d' => (int) env('UO_SHARE_OVERLAPS', 3),   // latihan bersamaan dari dua perangkat dalam 7 hari
        'takeovers_7d' => (int) env('UO_SHARE_TAKEOVERS', 5), // ambil-alih sesi antar perangkat dalam 7 hari
        'clear_days' => 7,          // tanda dihapus bila sinyal di bawah ambang selama sekian hari
        'message_every_days' => 7,  // pesan muncul lagi paling sering sekali per jeda ini selama masih ditandai
        'overlap_minutes' => 10,    // dua perangkat menyimpan sesi berjalan dalam selang ini = bersamaan
        'keep_days' => 30,          // catatan aktivitas perangkat disimpan sekian hari
    ],

    // PRD §4.9 B: ajakan "Belajar bersama?". Teks manfaat dari konfigurasi; selama (K) belum aktif, netral tanpa janji.
    'invite' => [
        'benefit_copy' => env('UO_REFERRAL_BENEFIT_COPY', 'Teman yang mendaftar lewat tautan Anda tercatat sebagai undangan Anda. Bila kelak ada manfaatnya, kami umumkan lebih dulu.'),
        'snooze_days' => (int) env('UO_INVITE_SNOOZE_DAYS', 14),
    ],

    // PRD §4.9 E: 2FA wajib untuk admin & penyusun di panel. Hanya lingkungan uji/CI yang mematikannya.
    'mfa_required' => (bool) env('UO_MFA_REQUIRED', true),
    // Cek password bocor (Have I Been Pwned, k-anonymity: hanya 5 karakter awal hash yang dikirim). Gagal terhubung = diizinkan.
    'pwned_check' => (bool) env('UO_PWNED_CHECK', true),
];
