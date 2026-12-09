# Kesiapan Chrome Web Store: UT Modul Loader

Berkas kerja untuk listing **Private** (PRD §4.7). Belum dipublikasikan. Akun pengembang (biaya sekali US$5) sebaiknya atas nama pemilik produk.

## Pernyataan tujuan tunggal

> Membaca modul yang dibuka pengguna di reader Perpustakaan Digital UT, dengan akunnya sendiri, sebagai bahan belajar.

## Justifikasi izin

| Izin | Untuk apa | Mengapa tidak bisa lebih sempit |
|---|---|---|
| `storage` | Menyimpan modul yang diambil, status pengambilan, dan cache versi di browser pengguna. | Tanpa penyimpanan, pengambilan panjang hilang saat popup ditutup. |
| `unlimitedStorage` | Satu buku BMP bisa melebihi kuota bawaan `chrome.storage.local`. | Kuota bawaan tidak cukup untuk beberapa modul sekaligus. |
| `webNavigation` | `getAllFrames` untuk menemukan frame reader dan mengirim pesan ke frame yang tepat. | Reader memuat isi buku di frame bersarang. |
| Host `https://univterbuka.kotobee.com/*` | Content script pembaca teks hanya di domain reader. | Tidak ada domain lain yang disentuh. |

Tahap 1 (0.3.0) **tidak menambah izin**. Cek pembaruan memakai `versi.json` publik dengan CORS terbuka di server, jadi tidak perlu izin host untuk `uo.glogor.com`.

## Bukti untuk peninjau

- Kode tidak memakai `chrome.cookies`, `document.cookie`, atau penyimpanan token. Skrip `scripts/rilis-ekstensi.py` dan server (`Contributor::SECRET_PATTERNS`) menolak paket yang mengandung pola tersebut.
- Teks dibaca dari DOM halaman yang sudah dibuka dan dirender untuk pengguna yang login. Ekstensi tidak memanggil API Perpustakaan Digital dan tidak melewati pembatasan login.
- Tidak ada permintaan jaringan selain `versi.json` publik (lihat `popup.js`, konstanta `LINKS.versions`).
- Kebijakan privasi publik: `https://uo.glogor.com/privasi-ekstensi` (sumber: `docs/privasi-ekstensi.md`).

## Materi listing

- **Nama:** "UT Modul Loader" berisiko disangka alat resmi UT. Usulan nama independen yang menunggu keputusan pemilik produk: "Pembaca Modul untuk Kontributor UO Simulator" atau "UO Simulator Modul Reader".
- **Ringkasan (≤132 karakter):** Baca modul BMP yang Anda buka sendiri di Perpustakaan Digital UT, simpan lokal sebagai bahan belajar.
- **Deskripsi:** alat baca lokal untuk kontributor soal UO Simulator. Teks tersimpan hanya di komputer Anda. Ekstensi tidak mengirim teks modul atau aktivitas baca ke mana pun, dan tidak menyentuh kata sandi atau cookie. Bila Anda menyambungkannya ke akun kontributor, ekstensi bisa mengirim soal yang Anda susun sendiri ke akun itu. UO Simulator bukan layanan resmi UT.
- **Kategori:** Pendidikan.
- **Ikon:** `apps/ut-modul-loader/icons/icon128.png`.
- **Tangkapan layar (1280×800):** belum dibuat. Perlu tampilan nyata dari akun kontributor: popup tab Modul di reader, progres, tab Tersimpan, tab Kontribusi, dan tab Bantuan. Teks modul di tangkapan layar harus disamarkan.

## Langkah berikutnya

1. Pemilik produk mendaftar akun pengembang dan memutuskan nama.
2. Unggah zip dari `dist/` sebagai **Private** untuk grup penguji tepercaya.
3. Bila ditolak, jalur zip dari server tetap menjadi cadangan.
