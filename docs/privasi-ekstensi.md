# Kebijakan privasi ekstensi UT Modul Loader

Berlaku untuk ekstensi Chrome **UT Modul Loader** versi 0.3.0 dan sesudahnya. Ekstensi ini dibuat untuk kontributor soal UO Simulator. UO Simulator **bukan layanan resmi Universitas Terbuka dan tidak berafiliasi dengan UT**.

## Tujuan tunggal

Membaca modul yang dibuka pengguna di reader Perpustakaan Digital UT, dengan akun pengguna sendiri, sebagai bahan belajar pribadi.

## Yang disimpan, dan di mana

- Teks modul yang Anda pilih untuk diambil disimpan **hanya di browser Anda** (penyimpanan lokal ekstensi), sampai Anda menghapusnya dari tab Tersimpan atau mencopot ekstensi.
- Hasil unduhan (berkas Markdown) tersimpan di folder unduhan komputer Anda.
- Status pemeriksaan versi (nomor versi terbaru dan versi yang ditarik) disimpan lokal paling lama 6 jam.

## Yang tidak dikirim

- Teks modul, judul buku, halaman yang dibaca, jumlah modul, dan waktu pemakaian **tidak pernah dikirim** ke UO Simulator atau pihak mana pun.
- Ekstensi **tidak membaca, menyimpan, atau mengirim** kata sandi, cookie, token, atau kredensial apa pun. Ekstensi memakai sesi login yang sudah Anda buka sendiri di browser.
- Tidak ada analitik, pelacak, atau iklan.

## Satu-satunya permintaan jaringan dari ekstensi

Saat popup dibuka (paling sering sekali per 6 jam), atau saat Anda menekan **Cek pembaruan**, ekstensi mengambil berkas publik `https://uo.glogor.com/ekstensi/versi.json`. Berkas ini hanya berisi nomor versi. Permintaan dikirim tanpa cookie dan tanpa identitas pengguna. Tombol di tab Kontribusi dan Bantuan hanya membuka halaman UO Simulator di tab baru, seperti tautan biasa.

## Izin yang dipakai

- `storage`, `unlimitedStorage`: menyimpan teks modul yang Anda ambil di komputer Anda sendiri. Satu modul bisa lebih besar dari batas penyimpanan bawaan.
- `webNavigation`: menemukan frame reader di dalam tab Perpustakaan Digital UT agar teks halaman bisa dibaca.
- Akses host `https://univterbuka.kotobee.com/*`: menjalankan pembaca teks hanya di halaman reader Perpustakaan Digital UT.

## Pertanyaan

Hubungi admin UO Simulator lewat halaman Kontribusi.
