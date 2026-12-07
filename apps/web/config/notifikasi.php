<?php

/*
 * Katalog notifikasi (PRD §4.10). Satu sumber untuk kategori, tipe, templat teks, prioritas, dan masa tampil.
 * Kategori WAJIB tidak bisa dimatikan pengguna; kategori opsional bisa dimatikan per kategori (dalam aplikasi
 * dan email terpisah). Email untuk kategori opsional bawaannya MATI (opt-in).
 */
return [
    'categories' => [
        'akun' => ['label' => 'Akun dan keamanan', 'mandatory' => true],
        'keputusan' => ['label' => 'Keputusan atas permohonan Anda', 'mandatory' => true],
        'syarat' => ['label' => 'Perubahan syarat dan perjanjian', 'mandatory' => true],
        'soal' => ['label' => 'Status soal yang Anda susun', 'mandatory' => false, 'roles' => ['penyusun', 'admin']],
        'poin' => ['label' => 'Poin kontributor', 'mandatory' => false, 'roles' => ['penyusun', 'admin']],
        'bank_soal' => ['label' => 'Bank soal yang Anda minta sudah tersedia', 'mandatory' => false],
        'pengumuman' => ['label' => 'Pengumuman UO Simulator', 'mandatory' => false],
        'afiliasi' => ['label' => 'Undangan dan teman yang mendaftar', 'mandatory' => false],
        'berbagi' => ['label' => 'Pemakaian akun di beberapa perangkat', 'mandatory' => false],
    ],

    // kode => kategori, prioritas (info|penting), masa tampil (hari), judul dan isi (:param diganti), tautan bawaan
    'types' => [
        'kontributor.disetujui' => ['category' => 'keputusan', 'priority' => 'penting', 'ttl' => 60, 'url' => '/kontribusi/ekstensi',
            'title' => 'Permohonan kontributor disetujui', 'body' => 'Anda kini kontributor. Unduh ekstensi dan baca panduannya di halaman Kontribusi.'],
        'kontributor.ditolak' => ['category' => 'keputusan', 'priority' => 'penting', 'ttl' => 60, 'url' => '/kontribusi',
            'title' => 'Permohonan kontributor ditolak', 'body' => 'Catatan admin: :note Anda boleh mengajukan lagi.'],
        'kontributor.daftar_tunggu' => ['category' => 'keputusan', 'priority' => 'info', 'ttl' => 60, 'url' => '/kontribusi',
            'title' => 'Permohonan kontributor masuk daftar tunggu', 'body' => ':message'],
        'kontributor.undangan' => ['category' => 'keputusan', 'priority' => 'penting', 'ttl' => 30, 'url' => '/kontribusi',
            'title' => 'Kami butuh bantuan Anda sebagai kontributor', 'body' => ':message'],
        'kontributor.dicabut' => ['category' => 'keputusan', 'priority' => 'penting', 'ttl' => 60, 'url' => '/kontribusi',
            'title' => 'Status kontributor Anda dicabut', 'body' => ':message'],
        'mk_tambah.disetujui' => ['category' => 'keputusan', 'priority' => 'info', 'ttl' => 30, 'url' => '/kontribusi',
            'title' => 'Permintaan Tambah MK :code disetujui', 'body' => 'Anda kini bisa menyusun soal untuk mata kuliah ini.'],
        'mk_tambah.ditolak' => ['category' => 'keputusan', 'priority' => 'info', 'ttl' => 30, 'url' => '/kontribusi',
            'title' => 'Permintaan Tambah MK :code ditolak', 'body' => 'Catatan admin: :note'],
        'soal.terbit' => ['category' => 'soal', 'priority' => 'info', 'ttl' => 30, 'url' => '/admin/questions',
            'title' => 'Soal :qid terbit', 'body' => 'Soal Anda untuk :code kini muncul di simulator.'],
        'soal.dikembalikan' => ['category' => 'keputusan', 'priority' => 'info', 'ttl' => 30, 'url' => '/admin/questions',
            'title' => 'Soal :qid perlu diperbaiki', 'body' => 'Catatan peninjau: :note'],
        'soal.ditarik' => ['category' => 'keputusan', 'priority' => 'info', 'ttl' => 30, 'url' => '/admin/questions',
            'title' => 'Soal :qid ditarik dari simulator', 'body' => 'Alasan: :note'],
        'poin.masuk' => ['category' => 'poin', 'priority' => 'info', 'ttl' => 30, 'url' => '/kontribusi',
            'title' => ':points poin untuk soal :qid', 'body' => 'Poin tersedia mulai :date setelah masa tunggu.'],
        'poin.dibatalkan' => ['category' => 'poin', 'priority' => 'info', 'ttl' => 30, 'url' => '/kontribusi',
            'title' => ':points poin dibatalkan', 'body' => ':note'],
        'bank.tersedia' => ['category' => 'bank_soal', 'priority' => 'penting', 'ttl' => 30, 'url' => '/mata-kuliah',
            'title' => 'Bank soal :code sudah tersedia', 'body' => ':code · :name kini bisa dipakai latihan. Tambahkan di halaman Mata kuliah.'],
        'perjanjian.baru' => ['category' => 'syarat', 'priority' => 'penting', 'ttl' => 90, 'url' => '/kontribusi',
            'title' => 'Perjanjian Kontributor diperbarui', 'body' => 'Setujui versi terbaru di halaman Kontribusi sebelum mengajukan soal baru.'],
        // dipakai (J) dan (L)
        'afiliasi.teman_daftar' => ['category' => 'afiliasi', 'priority' => 'info', 'ttl' => 30, 'url' => '/undang',
            'title' => 'Teman Anda mendaftar', 'body' => 'Seseorang mendaftar memakai kode undangan Anda. Terima kasih sudah mengajak.'],
        'berbagi.pesan' => ['category' => 'berbagi', 'priority' => 'info', 'ttl' => 14, 'url' => '/pengaturan/perangkat',
            'title' => 'Akun Anda dipakai di beberapa perangkat', 'body' => ':message'],
        'berbagi.peran_khusus' => ['category' => 'akun', 'priority' => 'penting', 'ttl' => 30, 'url' => '/pengaturan/perangkat',
            'title' => 'Akun :role sebaiknya tidak dibagikan', 'body' => ':message'],
        'akun.perangkat_baru' => ['category' => 'akun', 'priority' => 'info', 'ttl' => 30, 'url' => '/pengaturan/perangkat',
            'title' => 'Masuk dari perangkat baru', 'body' => 'Akun Anda baru saja dipakai masuk dari :device. Bila bukan Anda, ganti kata sandi.'],
    ],

    // Anti-spam: paling banyak N notifikasi per pengguna per kategori per jam; tipe sama + kunci sama tidak diulang dalam jendela ini.
    'per_hour' => 20,
    'dedupe_minutes' => 60 * 24,
    // Notifikasi yang sudah dibaca dihapus setelah sekian hari; yang kedaluwarsa dihapus harian.
    'keep_read_days' => 90,
];
