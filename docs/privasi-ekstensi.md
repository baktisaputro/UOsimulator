# Kebijakan privasi ekstensi UT Modul Loader

Berlaku untuk ekstensi Chrome **UT Modul Loader** versi 0.4.0 dan sesudahnya. Ekstensi ini dibuat untuk kontributor soal UO Simulator. UO Simulator **bukan layanan resmi Universitas Terbuka dan tidak berafiliasi dengan UT**.

## Tujuan tunggal

Membaca modul yang dibuka pengguna di reader Perpustakaan Digital UT, dengan akun pengguna sendiri, sebagai bahan belajar pribadi, dan (bila kontributor memilih) mengirim soal yang ia susun sendiri ke akun kontributornya di UO Simulator.

## Yang disimpan, dan di mana

- Teks modul yang Anda pilih untuk diambil disimpan **hanya di browser Anda** (penyimpanan lokal ekstensi), sampai Anda menghapusnya dari tab Tersimpan atau mencopot ekstensi.
- Hasil unduhan (berkas Markdown) tersimpan di folder unduhan komputer Anda.
- Status pemeriksaan versi (nomor versi terbaru dan versi yang ditarik) disimpan lokal paling lama 6 jam.
- Bila Anda menyambungkan ekstensi ke akun UO Simulator: **kode sambungan** (kunci acak untuk akun Anda, bukan kata sandi) dan nama tampilan Anda, disimpan lokal sampai Anda memutus sambungan. Server hanya menyimpan sidik (hash) kode itu. Kode berlaku 90 hari dan bisa diputus dari ekstensi atau dari halaman Kontribusi.

## Yang tidak dikirim

- Teks modul, judul buku, halaman yang dibaca, jumlah modul, dan waktu pemakaian **tidak pernah dikirim** ke UO Simulator atau pihak mana pun.
- Ekstensi **tidak membaca, menyimpan, atau mengirim** kata sandi, cookie, atau kredensial Perpustakaan Digital UT. Ekstensi memakai sesi login yang sudah Anda buka sendiri di browser. Satu-satunya kunci yang disimpan adalah kode sambungan UO Simulator di atas, yang Anda buat sendiri dan bisa Anda putus kapan saja.
- Tidak ada analitik, pelacak, atau iklan.

## Permintaan jaringan dari ekstensi

1. **Cek pembaruan.** Saat popup dibuka (paling sering sekali per 6 jam), atau saat Anda menekan **Cek pembaruan**, ekstensi mengambil berkas publik `https://uo.glogor.com/ekstensi/versi.json`. Berkas ini hanya berisi nomor versi. Permintaan dikirim tanpa cookie dan tanpa identitas pengguna.
2. **Kirim soal (hanya bila Anda menyambungkan akun dan menekan Kirim soal).** Ekstensi mengirim ke `https://uo.glogor.com/api/ekstensi/` hanya: kode mata kuliah, pilihan "langsung ajukan tinjauan", dan daftar soal dari berkas atau teks yang Anda pilih sendiri (pertanyaan, pilihan, kunci, pembahasan, rujukan halaman). Permintaan memakai kode sambungan, tanpa cookie. Server menolak kolom di luar skema soal dan teks yang terlalu panjang. Teks modul tersimpan dan hasil ekspor **tidak pernah** ikut terkirim. Ekstensi juga menanyakan nama dan daftar mata kuliah Anda untuk ditampilkan di popup, dan memberi tahu server saat Anda memutus sambungan.
3. **Menerima kode sambungan.** Di satu halaman saja, `https://uo.glogor.com/kontribusi/sambungkan`, skrip kecil ekstensi membaca kode sambungan yang Anda buat dengan menekan tombol di halaman itu, lalu menyimpannya lokal. Skrip ini tidak berjalan di halaman UO Simulator lainnya.

Tombol lain di tab Kontribusi dan Bantuan hanya membuka halaman UO Simulator di tab baru, seperti tautan biasa.

## Izin yang dipakai

- `storage`, `unlimitedStorage`: menyimpan teks modul yang Anda ambil di komputer Anda sendiri. Satu modul bisa lebih besar dari batas penyimpanan bawaan.
- `webNavigation`: menemukan frame reader di dalam tab Perpustakaan Digital UT agar teks halaman bisa dibaca.
- Akses host `https://univterbuka.kotobee.com/*`: menjalankan pembaca teks hanya di halaman reader Perpustakaan Digital UT.
- Akses host `https://uo.glogor.com/*` (sejak 0.4.0): mengirim soal ke akun Anda dan menerima kode sambungan di halaman Sambungkan ekstensi.

## Pertanyaan

Hubungi admin UO Simulator lewat halaman Kontribusi.
