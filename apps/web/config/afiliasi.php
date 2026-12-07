<?php

/* PRD §4.8: afiliasi & atribusi undangan (fondasi; hanya atribusi, tanpa imbalan). Nilai bawaan sambil menunggu keputusan pemilik produk. */
return [
    // Kode dari tautan disimpan di sesi first-party paling lama sekian menit sebelum registrasi.
    'session_minutes' => (int) env('UO_REF_SESSION_MINUTES', 60 * 24 * 7),
    // Pengguna tanpa pengundang boleh memasukkan kode dari profil dalam sekian hari sejak mendaftar (sekali saja).
    'profile_window_days' => (int) env('UO_REF_PROFILE_DAYS', 7),
    // Tanda kecurigaan: pendaftaran per kode dalam satu jam melewati angka ini (hanya penanda, tidak memblokir).
    'suspicious_per_hour' => (int) env('UO_REF_SUSPICIOUS_PER_HOUR', 10),
    // Alfabet tanpa karakter mudah tertukar (0/O, 1/I/L).
    'alphabet' => 'ABCDEFGHJKMNPQRSTUVWXYZ23456789',
    'length' => 6,
];
