<?php

return [
    // PRD §4.9 A: jumlah sesi latihan berjalan per akun (satu per perangkat); lewat batas → yang terlama dihapus.
    'max_active_sessions' => (int) env('UO_MAX_ACTIVE_SESSIONS', 3),
];
