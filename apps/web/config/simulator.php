<?php

return [
    // PRD §4.9 A: jumlah sesi latihan berjalan per akun (satu per perangkat); lewat batas → yang terlama dihapus.
    'max_active_sessions' => (int) env('UO_MAX_ACTIVE_SESSIONS', 3),

    // Batas percobaan masuk/daftar per IP per menit. Bawaan 6; hanya CI yang melonggarkannya (UO_AUTH_PER_MINUTE).
    'auth_per_minute' => (int) env('UO_AUTH_PER_MINUTE', 6),
];
