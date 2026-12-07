# UO Platform

Monorepo untuk dua project yang saling terhubung dalam pengembangan simulator ujian online (UO Simulator) untuk mahasiswa Universitas Terbuka (UT), jurusan Administrasi Bisnis semester 5.

## Struktur

```
apps/
  uo-simulator/      Web app simulator ujian (single-page app + bank soal per MK)
  ut-modul-loader/   Ekstensi Chrome (MV3) untuk membaca modul BMP lewat sesi login UT mahasiswa sendiri
docs/               Syarat & panduan kontributor (dirender di /kontribusi/ekstensi)
scripts/            rilis-ekstensi.py: paket zip ekstensi + pemeriksaan kredensial
```

### `apps/uo-simulator`

Single-page app (HTML/CSS/JS) berisi simulator ujian untuk 6 mata kuliah semester 5 Administrasi Bisnis:

- EKMA4483 — e-Bisnis
- FSAB4104 — Corporate Governance
- FSAB4306 — Etika dan Hukum Bisnis
- ADBI4441 — Praktik Bisnis di Indonesia
- ADPU4341 — Teori Organisasi
- ADBI4211 — Manajemen Risiko dan Asuransi

Setiap MK punya bank soal (`apps/uo-simulator/data/*.json`) berisi 50 soal objektif (pilihan ganda, sebab-akibat, analisis benar/salah, kombinasi) + soal essay, lengkap dengan kunci jawaban, pembahasan, dan rujukan halaman modul.

### `apps/ut-modul-loader`

> Distribusi hanya ke kontributor yang disetujui, lewat halaman **Kontribusi → Ekstensi & panduan**. Panduan pemasangan & pemakaian: [`docs/panduan-kontributor.md`](docs/panduan-kontributor.md). Rilis **otomatis saat deploy**: zip dibangun dari folder ini dan terbit sebagai rilis terbaru bila `version` di `manifest.json` naik (catatan rilis dari `CHANGELOG.md`). Paket manual: `python3 scripts/rilis-ekstensi.py`.

Ekstensi Chrome yang dipakai untuk membantu penyusunan bank soal: membaca isi modul BMP di reader digital UT (`univterbuka.kotobee.com`) **lewat sesi login mahasiswa sendiri**, lalu menampilkannya untuk dibaca/diekspor sebagai bahan penyusunan soal.

## Kenapa satu repo (monorepo)?

Kedua project berkembang bersamaan: konten yang dibaca lewat `ut-modul-loader` menjadi bahan baku soal di `uo-simulator`. Menyatukan keduanya dalam satu repo membuat histori perubahan dan versi selalu sinkron, dan perubahan yang menyentuh keduanya (mis. menambah MK baru) bisa jadi satu PR.

## Batasan dan etika penggunaan (penting)

- `ut-modul-loader` **hanya** membaca modul lewat sesi login UT milik pengguna sendiri. Tidak ada penyimpanan password, tidak ada pengambilan cookie/token, tidak ada pemanggilan endpoint backend/API perpustakaan (Kotobee) secara langsung, dan tidak ada upaya mengakali DRM/pembatasan akses.
- Teks modul (BMP) yang dibaca lewat ekstensi ini dipakai untuk menyusun bank soal (karya turunan: soal + pembahasan + rujukan halaman) oleh pembaca yang memang berhak atas akses tersebut — bukan untuk disimpan/dibagikan ulang sebagai teks modul mentah.
- `uo-simulator` hanya menyimpan dan menyajikan bank soal hasil penyusunan tersebut, bukan teks modul mentah.

## Pengembangan

Lihat README masing-masing folder di `apps/` untuk detail setup dan cara menjalankan tiap project.
