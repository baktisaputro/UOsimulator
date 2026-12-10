# Changelog UT Modul Loader

## 0.4.1

- **Tombol utama kuning**, satu per layar, sama seperti di situs UO Simulator. Tombol lain bergaris.
- **Penanda fokus keyboard** kini biru tua di latar terang (sebelumnya kuning, sulit terlihat) dan tetap kuning di header biru serta mode gelap.
- **Target klik minimal 44 px** untuk semua tombol, tab, tautan Semua/Kosongkan, dan baris pilihan.
- **Pesan galat dan peringatan** selalu diberi ikon ⚠ dan teks. Hasil kiriman soal kini memakai label status (Diajukan, Draf, Dilewati, Ditolak), bukan hanya garis warna.
- Kolom tempel soal punya label yang terlihat. Tombol hapus modul menyebutkan bahwa perlu ditekan sekali lagi.
- Animasi berulang (denyut titik status, kilau bilah progres, putaran ikon modul) dihapus. Progres tetap terlihat dari persentase yang naik.
- Judul file Markdown hasil ekspor memakai pemisah `·`.
- **Izin tidak berubah.**

## 0.4.0

- **Kirim soal langsung dari ekstensi.** Di tab **Kontribusi**, sambungkan ekstensi ke akun kontributor Anda sekali saja (tombol **Sambungkan akun UO Simulator**). Setelah itu pilih atau jatuhkan berkas soal (.json), atau tempel isinya, lalu klik **Kirim soal**. Soal masuk sebagai draf di Bank Soal Anda; centang **Langsung ajukan tinjauan** agar soal yang lengkap langsung diajukan. Hasilnya ditampilkan per soal: masuk, dilewati, atau ditolak beserta alasannya.
- **Yang dikirim hanya soal** (`code`, `review`, `questions`). Teks modul, hasil ekspor, dan aktivitas baca tidak pernah dikirim. Server menolak kolom di luar skema soal dan teks yang terlalu panjang.
- Sambungan berlaku 90 hari dan bisa diputus dari ekstensi atau dari halaman Kontribusi.
- **Izin bertambah:** host `https://uo.glogor.com/*` (untuk mengirim soal dan menerima kode sambungan di halaman Sambungkan ekstensi). Chrome akan meminta persetujuan saat pembaruan.

## 0.3.0

- Tab baru **Kontribusi**: dasbor kontribusi, susun & impor soal, panduan lengkap, dan unduh versi terbaru (dibuka di tab baru).
- Tab baru **Bantuan**: versi terpasang, cek pembaruan, mulai cepat, pemecahan masalah, dan info untuk melapor ke admin. Diagnostik pindah ke dalam Bantuan.
- Kartu **Langkah berikut** setelah ekspor selesai.
- Banner bila versi terpasang ditarik (merah) atau ada versi baru (informasi). Ekstensi membaca berkas publik `versi.json` tanpa identitas apa pun. Bila jaringan gagal, pembacaan modul tidak terganggu.
- Aksesibilitas: peran tab dengan navigasi panah, progres dan toast dibacakan pembaca layar, penanda status disertai teks.
- **Izin tidak berubah** (storage, unlimitedStorage, webNavigation; host hanya Perpustakaan Digital UT).

## 0.2.0

- Rilis pertama untuk kontributor UO Simulator.
- Baca modul BMP yang Anda buka di reader Perpustakaan Digital UT, lewat sesi login Anda sendiri.
- Ekspor per modul ke Markdown, tersimpan hanya di komputer Anda.
