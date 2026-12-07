# PRD — UO Platform

**Status:** Living document — Simulator inti berjalan (6 MK). Versi SaaS (`apps/web`, Laravel) dan Admin Dashboard sudah dibangun dan live di https://uo.glogor.com (PR #2).
**Terakhir diperbarui:** 2026-12-05

## 1. Latar Belakang

Mahasiswa Universitas Terbuka (UT) — khususnya jurusan Administrasi Bisnis semester 5 — belajar dari BMP (Buku Materi Pokok) yang hanya bisa diakses lewat reader digital Kotobee (`univterbuka.kotobee.com`) memakai akun UT masing-masing. Tidak ada alat latihan soal terstruktur di luar tes formatif singkat yang ada di tiap modul.

UO Platform dibangun untuk mengisi gap itu: simulator ujian online yang menyerupai kondisi UAS asli, disusun dari bank soal yang dikarang berdasarkan isi BMP — bukan sekadar hafalan, tapi alat untuk memahamkan peserta.

## 2. Tujuan

- Memberi mahasiswa UT alat latihan yang mendekati kondisi ujian asli (format soal, jumlah soal, ambang nilai minimum) untuk 6 MK semester 5 Administrasi Bisnis.
- Membantu mahasiswa mengidentifikasi KB (Kegiatan Belajar) atau modul yang masih lemah lewat histori pengerjaan.
- Melakukan ini **tanpa** melanggar hak akses UT atas BMP-nya sendiri: tidak menyimpan/membagikan teks modul mentah, tidak mengakali sistem akses Kotobee.

## 3. Target Pengguna

Mahasiswa UT aktif yang sudah terdaftar dan punya akses sah ke `univterbuka.kotobee.com` untuk MK yang bersangkutan.

- **Sekarang:** bank soal baru tersedia untuk satu program studi (Administrasi Bisnis) dan satu semester (5).
- **Target jangka panjang:** seluruh program studi dan semua semester UT. Karena itu platform harus siap multi-program-studi sejak sekarang (lihat §4.4), walaupun isinya masih satu.
- **Kontributor:** mahasiswa yang punya akses sah ke modul UT dan mau menyusun soal untuk MK-nya. Mereka mendaftar, disetujui admin, lalu mendapat akses ke ekstensi authoring dan panduannya (lihat §4.5).

## 4. Lingkup Produk

Dua komponen yang saling terhubung dalam satu monorepo:

### 4.1 `apps/uo-simulator` — Simulator Ujian (produk utama, user-facing)

**Fitur yang sudah ada:**
- 6 bank soal MK semester 5 Administrasi Bisnis: EKMA4483, FSAB4104, FSAB4306, ADBI4441, ADPU4341, ADBI4211 — masing-masing 50 soal objektif (pilihan ganda, sebab-akibat, analisis benar/salah, kombinasi) + soal essay, lengkap kunci jawaban, pembahasan, dan rujukan halaman modul.
- 3 mode: **Ujian** (disimulasikan seperti UAS — terkunci sampai selesai), **Belajar** (pembahasan langsung per soal), **Evaluasi**.
- Format soal & waktu per MK menyesuaikan jumlah soal yang wajar (MK hitungan berat bisa lebih sedikit dari 50 soal objektif bila modul sumber memang tidak cukup).
- Ambang nilai minimum UT (30%) ditampilkan berdampingan dengan target pribadi pengguna, dengan indikator Aman/Waspada/Kritis.
- Badge/indikator jenis soal yang jelas secara visual (warna + ikon per tipe).
- UI ringan dengan animasi halus (count-up skor, reveal bar, transisi), dihormati `prefers-reduced-motion`.
- Persistensi histori pengerjaan lintas device via kapabilitas `db` Claude Artifact, fallback ke `localStorage`.
- **Rotasi soal** sebagai sumber paket bawaan: soal yang paling jarang muncul didahulukan, sehingga tiap sesi berganti soal.
- **Remedial berbasis histori**: paket hanya berisi soal objektif yang *terakhir* dijawab salah/kosong; soal keluar dari daftar setelah dijawab benar. Bisa dimulai dari kartu MK di beranda (mode Belajar), dari halaman pengaturan sesi, atau dari halaman hasil.
- Kartu MK menampilkan cakupan (`sudah muncul X/Y soal`) dan jumlah soal yang perlu diulang.

**Mode server (SaaS, `apps/web`):** simulator yang sama disajikan oleh aplikasi Laravel. Mahasiswa punya akun sendiri (terpisah dari akun UT), memilih MK yang diambil, dan hanya bisa mensimulasikan MK itu. Bank soal (hanya soal terbit & valid), histori, dan sesi aktif disimpan di database server sehingga bisa diakses lintas device. Ambang nilai minimum dibaca per MK (bawaan 30%).

### 4.2 `apps/ut-modul-loader` — Ekstensi Chrome (alat internal/authoring)

**Fungsi:** membaca isi modul BMP di reader Kotobee **lewat sesi login UT milik pengguna ekstensi sendiri**, menampilkan dan mengekspornya (Markdown) sebagai bahan untuk menyusun soal baru.

**Bukan untuk:** dipakai mahasiswa saat ujian, atau untuk mengumpulkan/menyimpan teks modul secara terpusat.

**Distribusi:** ke kontributor yang sudah disetujui, lewat halaman Ekstensi & Panduan di akun mereka (lihat §4.5). Ekstensi tidak berisi kunci atau kredensial apa pun dan tidak mengirim data ke server.

**Fitur:** pemilihan modul per buku, progres pengambilan (badge toolbar + ring di popup), penyimpanan lokal per buku, ekspor ke Markdown, tombol pintas ke halaman Library UT.

**Rencana untuk kontributor:** tab Kontribusi dan Bantuan, kartu langkah berikut, cek pembaruan, perbaikan aksesibilitas, dan panduan mulai cepat (lihat §4.7).

### 4.3 Admin Dashboard — dibangun (`apps/web`, panel `/admin`)

**Status:** sudah dibangun dengan Laravel 12 + Filament (PR #2). Scope di bawah tetap menjadi acuan; tabel ini mencatat status implementasinya.

| Scope | Status | Di mana |
|---|---|---|
| CRUD soal per MK/modul/KB + duplikat | ✅ | Konten → Bank Soal (form per jenis soal, aksi *Duplikat*) |
| Antrean review kontributor | ✅ | Status draf → perlu ditinjau → terbit; admin menerbitkan atau mengembalikan dengan catatan |
| Validasi otomatis struktur soal | ✅ | Kolom & filter *Valid* di Bank Soal; berlaku juga untuk soal hasil impor. Soal tidak valid tidak bisa diterbitkan dan tidak dikirim ke simulator |
| Metadata MK (jumlah soal, waktu, hitungan, ambang nilai per MK) | ✅ | Konten → Mata Kuliah |
| Pengguna, enrolment, gating akses | ✅ | Manajemen → Pengguna; mahasiswa memilih MK sendiri |
| Histori & skor pengguna (untuk dukungan) | ✅ | Manajemen → Riwayat Sesi (hanya baca), Laporan → Progres mahasiswa |
| Kelola kontributor | ✅ | Peran `penyusun` di Manajemen → Pengguna |
| Statistik pemakaian, soal paling sering salah, KB/modul lemah | ✅ | Dasbor, Manajemen → Laporan (ekspor CSV) |
| Audit log perubahan bank soal | ✅ | Manajemen → Audit Log, dan tab *Riwayat perubahan* di tiap soal. Mencatat buat/ubah/status/hapus/impor/duplikat, pelaku, waktu, dan selisih per field. Dimulai sejak 5 Des 2026 |

Peran: `admin` (semua), `penyusun` (menyusun & mengajukan soal; tidak melihat data mahasiswa; di UI berlabel "Kontributor", lihat §4.5), `mahasiswa` (hanya simulator).

**Dikelola dari sini:**

- **Konten / bank soal**
  - CRUD soal per MK (tambah/edit/hapus/duplikat), per modul & KB.
  - Antrean review soal baru dari kontributor — approve/reject sebelum masuk bank resmi (prasyarat: model kontributor di §6-A berjalan).
  - Validasi otomatis struktur soal (id unik, indeks jawaban valid per tipe, field wajib terisi — setara script `/tmp/val.py` yang masih dijalankan manual sekarang) ditampilkan sebagai status di UI.
  - Metadata MK: jumlah soal target, format ujian (waktu, jumlah soal, ada/tidaknya hitungan), ambang nilai minimum per MK bila berbeda-beda.

- **Mahasiswa / pengguna** (relevan begitu arah SaaS di §6-B berjalan)
  - Daftar pengguna dan status enrolment per MK — dasar untuk gating akses simulasi sesuai MK yang memang mereka ambil.
  - Lihat histori & skor pengguna untuk keperluan dukungan (bukan untuk mengintip/membocorkan jawaban orang lain).
  - Kelola kontributor: siapa yang punya hak submit soal baru.

- **Operasional**
  - Statistik pemakaian: MK mana paling sering disimulasikan, soal mana yang paling sering dijawab salah (berguna juga untuk tahu KB mana yang bank soalnya perlu ditambah).
  - Audit log perubahan bank soal: siapa mengubah apa, kapan.

**Secara eksplisit TIDAK ada di dashboard admin** (biar konsisten dengan §5):
  - Tidak ada fitur melihat atau menyimpan teks modul (BMP) mentah.
  - Tidak ada tombol "fetch modul" otomatis dari dashboard. Pengambilan modul untuk authoring tetap lewat `ut-modul-loader`, satu sesi login per pembaca, di luar dashboard ini.

**Akses:** role admin terpisah dari role mahasiswa/kontributor; perubahan pada bank soal lewat dashboard sebaiknya tercatat di audit log di atas, bukan langsung overwrite file JSON secara diam-diam seperti alur manual yang dipakai sekarang.

### 4.4 Profil Pengguna & Rekomendasi MK — dibangun (`apps/web`)

**Status implementasi:** onboarding `/profil` setelah daftar (bisa dilewati), halaman `/mata-kuliah` diurutkan menurut lima tingkat rekomendasi dengan pencarian, keadaan kosong + "Beri tahu saya" (per prodi dan per MK), admin *Konten → Program Studi* (katalog + pemetaan MK, semester saran, MK umum), *Manajemen → Permintaan Bank Soal* (ekspor CSV), dan tabel pengguna per prodi di dasbor. Katalog awal berisi 14 program studi (hanya Ilmu Administrasi Bisnis yang sudah punya bank soal); kode & daftarnya perlu dicek/dilengkapi admin. Profil (prodi/semester) disimpan terpisah dari enrolment: mengubah profil tidak mengubah MK yang sedang diambil.

**Masalah:** daftar MK saat ini datar dan hanya memuat satu program studi. Begitu bank soal bertambah ke program studi lain, mahasiswa harus mencari MK-nya sendiri di antara puluhan MK yang tidak relevan.

**Tujuan:** begitu masuk, mahasiswa langsung melihat MK yang relevan untuknya, tanpa mencari manual. Semua MK tetap bisa diakses lewat pencarian/filter.

**Prinsip:**
- Profil dipakai **hanya untuk mengurutkan dan menyaring rekomendasi**, bukan untuk membatasi akses. Klaim jurusan/semester tidak bisa diverifikasi dan kita tidak menyentuh data akun UT (§5). Gating akses simulasi tetap lewat enrolment yang sudah ada (tabel `enrolments`).
- **Semester adalah sinyal lemah.** Mahasiswa UT banyak yang part-time dan tidak mengikuti skema semester ideal, jadi sinyal terkuat adalah *MK yang sedang diambil*.
- **Data minimum.** Tidak meminta NIM atau data identitas UT. Semua isian profil opsional kecuali program studi, dan boleh dilewati lalu diisi nanti (UU PDP No. 27/2022, prinsip minimasi data).

**Input profil (onboarding setelah pendaftaran, dan bisa diubah di halaman profil):**

| Isian | Wajib | Catatan |
|---|---|---|
| Program studi | Ya (boleh "Lewati dulu") | Satu pilihan dari katalog program studi |
| Semester | Tidak | Angka 1–14, hanya petunjuk |
| MK yang sedang diambil | Tidak | Multi-pilih dari katalog MK program studi itu; mengisi `enrolments` yang sudah ada |

**Urutan rekomendasi** (tiap tingkat diurutkan lalu digabung, tanpa duplikat):
1. MK yang ditandai "sedang saya ambil"
2. MK program studi itu pada semester pengguna
3. MK program studi itu pada semester sekitarnya (±1)
4. MK umum lintas program studi (mis. kelompok MKWI)
5. Sisanya

Jika semester tidak diisi, lewati tingkat 2–3 dan tampilkan MK program studi diurutkan menurut semester sarannya.

**Model data (di atas skema `apps/web` yang ada):**
- `programs` — program studi (kode, nama, fakultas opsional).
- `course_program` — pivot many-to-many antara `courses` dan `programs`, dengan kolom `suggested_semester` (nullable) dan `is_general` (boolean, untuk MK umum). Many-to-many karena satu MK dipakai banyak program studi dan semesternya bisa berbeda per program.
- `users.program_id` (nullable), `users.semester` (nullable).
- `course_requests` — permintaan "beri tahu saya": `user_id`, `program_id`, `course_id` (nullable bila belum ada MK-nya), `created_at`. Unik per `user_id` + `program_id` + `course_id`.
- `enrolments` tetap dipakai apa adanya.

**Keadaan kosong (program studi belum punya bank soal):** tampilkan "Bank soal untuk program studi ini belum tersedia" dengan tombol "Beri tahu saya saat siap". Klik menyimpan satu baris `course_requests`. Ini sinyal permintaan nyata untuk admin. (Penghubung ke kontributor, yaitu ajakan "Bantu susun soalnya" dan papan peluang, ada di §4.5.)

**Admin (tambahan §4.3):**
- Kelola katalog program studi, dan pemetaan MK ↔ program studi + semester saran.
- Laporan permintaan: jumlah `course_requests` per program studi/MK, diurutkan menurun, dengan ekspor CSV, sebagai dasar memutuskan bank soal mana yang disusun berikutnya.
- Jumlah pengguna per program studi di dasbor.

**Kriteria penerimaan:**
- Pengguna baru dengan program studi Administrasi Bisnis melihat 6 MK semester 5 teratas tanpa mencari.
- Pengguna yang melewati profil tetap bisa melihat dan mencari semua MK.
- Pengguna dengan program studi tanpa bank soal melihat keadaan kosong dan bisa meminta pemberitahuan sekali per program studi/MK.
- Mengubah profil mengubah urutan rekomendasi langsung, tanpa mengubah enrolment yang sudah ada.
- Admin bisa menambah program studi dan memetakan MK ke dalamnya tanpa mengubah kode.
- Tidak ada kolom NIM, kata sandi UT, atau data akun UT di skema ini (§5).
- Uji otomatis mencakup urutan rekomendasi (semua lima tingkat, dengan dan tanpa semester) dan keadaan kosong.

**Di luar scope bagian ini:** verifikasi jurusan/semester ke UT, notifikasi email/push ketika bank soal siap (cukup tercatat di `course_requests` dulu), dan rekomendasi berbasis histori skor (sudah ada lewat remedial di §4.1).

### 4.5 Akun Kontributor & Akses Ekstensi

**Status (2026-12-07): sudah dibangun; formulir kontributor masih tertutup** sampai bagian *Hak dan penarikan* di `docs/perjanjian-kontributor.md` diisi pemilik produk (penanda `[[PERLU DIISI …]]` menutup formulir otomatis). Keputusan atas pertanyaan terbuka:

| Hal | Keputusan |
|---|---|
| Verifikasi | Pernyataan diri (Perjanjian) + review admin |
| Distribusi | Zip dari server saja |
| Atribusi | Nama tidak tampil di soal |
| Teks hukum | Draf v1 `docs/syarat-ketentuan.md` (aktif di registrasi) dan `docs/perjanjian-kontributor.md` (perlu ditinjau) |
| Masa simpan kontak | Dihapus 90 hari setelah keputusan bila tanpa izin; izin dihubungi lagi berlaku 12 bulan |
| SMTP | Belum ada. Verifikasi email dan email notifikasi dibangun dengan sakelar `UO_VERIFY_EMAIL`, `UO_SEND_MAIL`, `UO_ADMIN_MAIL` (semua mati). Selama mati, syarat verifikasi dilewati dan pemberitahuan hanya di aplikasi |
| Ambang papan peluang | 3 peminta (`UO_OPPORTUNITY_THRESHOLD`) |
| Target soal per MK | Jumlah soal ujian MK (`exam_n`, bawaan 50 soal objektif) |
| Bonus permintaan (§4.6) | Ditunda |

Yang dibangun: S&K berversi di registrasi; verifikasi email bersakelar; formulir `/kontribusi` sesuai tabel isian (WhatsApp dinormalisasi `+62`, prodi "Lainnya", MK opsional, izin dihubungi lagi, S&K + Perjanjian terpisah dengan teks lengkap); satu permohonan menunggu per pengguna; notifikasi admin (badge, widget dasbor, lonceng Filament, email opsional); halaman detail permohonan dengan aksi Setujui (cakupan MK) / Tolak (catatan wajib) / Daftar tunggu / Undang (hanya aktif bila ada izin); semua keputusan di audit log; pemberitahuan ke pemohon di `/kontribusi` dan beranda simulator; cabut izin dari `/kontribusi` langsung menghapus kontak; `uo:hapus-kontak` harian (cron hosting lewat `deploy/cpanel-deploy.sh cron-harian`); ajakan "Bantu susun soalnya" di keadaan kosong; papan peluang (angka agregat ≥ ambang, tanpa identitas); permintaan tambahan cakupan + persetujuan admin; laporan *Permintaan vs Pasokan* + CSV; banner "bank soal sudah tersedia" untuk peminta (sekali, lewat `course_requests.notified_at`); Perjanjian versi baru wajib disetujui ulang sebelum mengajukan soal atau mengunduh; halaman Ekstensi & Panduan, unduhan terkendali, rilis ekstensi; pembatasan MK kontributor; status soal Ditarik.

Fondasinya dari §4.3: peran `penyusun`, impor JSON sebagai draf, antrean review (draf → perlu ditinjau → terbit), validasi otomatis, dan audit log.

**Masalah:** satu orang tidak bisa membaca semua BMP untuk semua program studi dan semester. Penskalaan yang sah adalah banyak mahasiswa yang masing-masing sudah punya akses ke modulnya, menyusun soal turunan lewat sesi login mereka sendiri. Saat ini belum ada jalur bagi mahasiswa untuk menjadi kontributor, dan ekstensi (§4.2) belum punya cara distribusi maupun panduan yang terkendali.

**Tujuan:** mahasiswa yang punya akses modul UT dan mau berkontribusi bisa mendaftar, disetujui, lalu mendapat (1) tautan unduh ekstensi Chrome versi terbaru dan (2) panduan pemasangan serta penggunaannya, dalam satu tempat di akunnya.

**Prinsip:**
- **Kontributor adalah peran `penyusun` yang sudah ada**, dengan label UI "Kontributor". Tidak ada peran baru dan tidak ada sistem login terpisah. Mahasiswa mengajukan, admin menyetujui. Kontributor tidak bisa menerbitkan soal sendiri (admin menerbitkan, sesuai alur review §4.3) dan tidak melihat data mahasiswa.
- **Platform tidak memverifikasi akses library UT** dan tidak boleh mencoba, karena itu berarti menyentuh sesi atau kredensial pengguna (§5.1–5.2). Dasar kepercayaan adalah pernyataan diri, ditambah kualitas pekerjaan yang diperiksa peninjau lewat sitasi halaman modul.
- **Ekstensi tidak pernah mengirim apa pun ke server.** Alurnya selalu: baca di sesi sendiri → ekspor lokal → susun soal dengan kata sendiri → unggah manual lewat Impor JSON sebagai draf. Server hanya menerima skema soal, tidak pernah teks modul mentah (§5.4).
- **Pembatasan unduhan adalah tata kelola, bukan keamanan.** Ekstensi tidak berisi rahasia (tidak ada kunci API, token, atau accesskey, §5.3), jadi tujuan membatasi unduhan adalah memastikan pengguna sudah menyetujui Perjanjian Kontributor dan mendapat versi yang benar, bukan menyembunyikan kode.

**Alur pendaftaran** (dua tahap: registrasi pengguna biasa, lalu permohonan kontributor):

1. **Registrasi pengguna biasa.** Sudah ada (nama, email, password). Tambahan yang dibutuhkan: (a) centang persetujuan **Syarat & Ketentuan** umum dengan versi tercatat, dan (b) verifikasi email lewat tautan. Keduanya belum ada di aplikasi saat ini (`User` belum memakai verifikasi email, dan form daftar belum punya persetujuan S&K). **Prasyarat teknis:** verifikasi email butuh SMTP sungguhan di produksi, sedangkan `.env.example` masih memakai `MAIL_MAILER=log`.
2. **Profil** (§4.4) tetap opsional dan tidak diwajibkan untuk menjadi kontributor.
3. **Formulir "Daftar jadi kontributor"** di `/kontribusi`, bisa diisi pengguna mana pun yang sudah login dan email-nya terverifikasi. Isian yang sudah diketahui (nama, program studi, semester dari profil) diisikan otomatis dan bisa diubah:

| Isian | Wajib | Catatan |
|---|---|---|
| Nama lengkap | Ya | Diisikan dari akun. Dipakai untuk komunikasi, dan untuk atribusi bila atribusi diaktifkan |
| Program studi di UT | Ya | Pilih dari katalog `programs` (§4.4). Ada opsi "Lainnya" dengan isian bebas bila programnya belum ada di katalog |
| Semester | Ya | Angka 1–14 |
| Email kontak | Ya | Diketik ulang sebagai konfirmasi dan harus sama persis dengan email akun yang sudah terverifikasi |
| Nomor WhatsApp | Tidak | Format Indonesia dinormalisasi (+62). Hanya untuk dihubungi admin soal permohonan dan kontribusi, tidak ditampilkan ke pengguna lain |
| MK yang ingin dikontribusikan | Tidak | Multi-pilih dari katalog. Menjadi usulan awal cakupan bagi admin |
| Izin dihubungi lagi | Tidak | Centang opsional, tidak dicentang secara bawaan: "Boleh hubungi saya lagi bila platform butuh kontributor untuk program studi atau MK saya". Menentukan apakah kontak disimpan setelah keputusan (lihat langkah 10) |
| Persetujuan Syarat & Ketentuan | Ya | Centang (versi tercatat) |
| Persetujuan Perjanjian Kontributor | Ya | Centang terpisah. Teks lengkap tampil dan harus bisa dibaca sebelum bisa dicentang |

Tidak ada NIM, kata sandi UT, atau data akun UT di formulir ini (§5).

4. **Perjanjian Kontributor** (teks disusun bersama pemilik produk dan ditinjau ringan, versinya tercatat). Isi minimum:
   - **Bukan bocoran soal.** Soal yang diajukan adalah soal latihan yang disusun dari modul, bukan soal ujian sebenarnya (UAS atau ujian resmi UT). Kontributor tidak mengajukan soal yang ia ketahui atau peroleh dari ujian asli atau sumber yang tidak sah. Platform tidak menjanjikan kesamaan dengan soal ujian.
   - **Akses sah dan sesi sendiri.** Kontributor punya akses sah ke modul yang ia pakai dan hanya membaca lewat sesi login miliknya sendiri.
   - **Kata sendiri, tanpa teks modul mentah.** Kontributor tidak mengunggah atau membagikan teks modul maupun hasil ekspor ekstensi, dan tidak mengakali pembatasan akses atau DRM.
   - **Kebenaran isi.** Kontributor bertanggung jawab atas akurasi soal, kunci, dan sitasi, serta bersedia merevisi bila diminta peninjau.
   - **Hak dan penarikan.** Kontributor memberi hak pakai atas soal yang ia ajukan kepada platform (rincian mengikuti keputusan lisensi di pertanyaan terbuka). Platform berhak menolak atau menarik soal, termasuk bila ada keberatan dari pemegang hak, dan poin terkait dibatalkan.
   - **Poin.** Tidak bernilai tunai, tidak bisa dipindahtangankan, bisa dibatalkan (§4.6).
   - **Satu orang satu akun** dan data pendaftaran yang benar.
   - **Pencabutan peran** bila terjadi pelanggaran.
   - **Data pribadi.** Nama dan kontak diproses hanya untuk verifikasi permohonan dan komunikasi soal kontribusi (UU PDP No. 27/2022), tidak dijual atau dibagikan.
   - **Independen.** Platform ini bukan layanan resmi UT dan tidak berafiliasi dengan UT.
5. **Notifikasi ke admin** saat permohonan masuk: (a) badge angka di menu *Manajemen → Permohonan Kontributor*, memakai pola yang sama dengan badge "Perlu ditinjau" di Bank Soal, (b) widget "Permohonan kontributor menunggu" di dasbor, (c) notifikasi database Filament (ikon lonceng) ke semua admin, (d) email ke admin sebagai opsi konfigurasi, nonaktif secara bawaan.
6. **Keputusan admin** di halaman detail permohonan yang menampilkan semua isian: **Setujui** (wajib menetapkan cakupan MK, diisikan dari usulan pemohon) **Tolak** (catatan wajib), atau **Daftar tunggu** (catatan opsional, untuk pemohon yang layak tetapi belum dibutuhkan saat ini, mis. MK-nya sudah tercukupi). Semua keputusan tercatat di audit log (pelaku, waktu, keputusan).
7. **Setelah keputusan.** Pemohon melihat statusnya di `/kontribusi` (menunggu, disetujui, ditolak dengan catatan) dan diberi tahu lewat notifikasi di aplikasi dan email. Disetujui: pengguna mendapat peran `penyusun`, hak mengajukan soal untuk MK dalam cakupan, dan akses ke halaman Ekstensi & Panduan. Ditolak: peran tidak berubah dan pemohon boleh mengajukan ulang (isian terisi dari permohonan sebelumnya). Daftar tunggu: peran tidak berubah dan pemohon diberi tahu bahwa permohonannya disimpan untuk dipertimbangkan nanti. Hanya satu permohonan berstatus menunggu per pengguna.
8. **Pencabutan.** Admin bisa mencabut peran kapan saja (status `revoked`, peran kembali `mahasiswa`). Soal yang sudah terbit tidak ikut terhapus dan atribusi penyusunnya tetap tercatat.
9. **Versi baru perjanjian** mewajibkan kontributor menyetujui ulang sebelum bisa mengajukan soal baru atau mengunduh ekstensi.
10. **Daftar tunggu dan kontak.** Admin bisa menyaring permohonan berstatus daftar tunggu per program studi dan MK, dan membandingkannya dengan laporan *Permintaan Bank Soal* (§4.4), untuk memilih siapa yang diundang ketika ada kebutuhan kontributor. Undangan lewat kontak yang diberikan hanya dikirim ke pemohon yang mencentang izin dihubungi lagi. Pemohon lain hanya diberi tahu di dalam aplikasi lewat akun mereka. Pemohon bisa mencabut izin kapan saja dari `/kontribusi`, dan kontaknya langsung dihapus. Kontak pemohon yang tidak memberi izin dihapus setelah masa simpan tertentu sejak keputusan (diputuskan pemilik produk). Catatan permohonan lainnya (nama, program studi, semester, status, catatan admin) tetap tersimpan untuk audit dan pencegahan pengajuan ganda. Penghapusan berjalan otomatis lewat perintah terjadwal dan tercatat di audit log.

**Penghubung: permintaan bank soal → peluang kontributor.** Permintaan "Beri tahu saya" (`course_requests`, §4.4) adalah sinyal kebutuhan, kontributor adalah pasokan. Platform menghubungkan keduanya:
1. **Dari keadaan kosong (§4.4).** Di bawah tombol "Beri tahu saya saat siap", tampilkan ajakan "Punya akses ke modul MK ini? Bantu susun soalnya". Tautannya membuka formulir kontributor dengan program studi dan MK yang diminta sudah terisi (sebagai usulan cakupan).
2. **Papan peluang di `/kontribusi`**, terlihat oleh semua pengguna yang login. Isinya daftar MK dan program studi yang belum punya bank soal atau belum mencapai target soal, diurutkan menurut jumlah permintaan. Yang ditampilkan hanya angka agregat ("N mahasiswa menunggu"), tidak pernah identitas peminta, dan angka baru tampil di atas ambang kecil yang bisa dikonfigurasi agar tidak mengarah ke individu. Tombol "Saya bisa bantu" membuka formulir apply untuk non-kontributor. Untuk kontributor yang cakupannya belum mencakup MK itu, tombolnya mengajukan **tambahan cakupan** lewat formulir singkat tanpa mengisi ulang identitas.
3. **Laporan admin "Permintaan vs Pasokan"** per program studi dan MK: jumlah permintaan, kontributor yang disetujui, pemohon di daftar tunggu, soal terbit dibanding target. Kesenjangan (permintaan tinggi, pasokan nol) ditandai. Dari sini admin memutuskan MK mana yang diprioritaskan dan siapa yang diundang dari daftar tunggu (langkah 10), dan laporannya bisa diekspor CSV.
4. **Penutup siklus.** Saat bank soal untuk MK yang diminta berstatus tersedia, pengguna yang menekan "Beri tahu saya" diberi tahu di dalam aplikasi (banner di beranda). Pemberitahuan email tetap di luar scope sampai SMTP produksi siap.
5. **Insentif opsional (§4.6).** Admin bisa mengaktifkan bonus poin untuk MK berstatus permintaan tinggi yang belum punya bank soal. Bonus tetap hanya cair untuk soal yang lolos review.

**Akses ekstensi dan panduan (hanya untuk `penyusun` dan `admin`):**
- Halaman **Kontribusi → Ekstensi & Panduan** (`/kontribusi/ekstensi`). Mahasiswa biasa tidak melihat menunya. Bila mengakses langsung, ia diarahkan ke `/kontribusi` dengan ajakan mendaftar.
- Isi halaman: tombol unduh versi terbaru, nomor versi, tanggal rilis, ukuran, checksum SHA-256, changelog singkat, dan penanda bila ada versi lama yang ditarik.
- Unduhan lewat rute terautentikasi `/kontribusi/ekstensi/unduh/{versi}` yang mengalirkan berkas dari penyimpanan privat (`storage/app/private`), bukan dari folder publik. Pengguna yang belum menyetujui Perjanjian Kontributor versi terbaru harus menyetujuinya dulu.
- Setiap unduhan tercatat di `extension_downloads` (pengguna, versi, waktu) agar admin tahu siapa memakai versi mana dan bisa menginformasikan versi yang ditarik. Pencatatan ini tidak memuat apa pun tentang aktivitas membaca modul.
- **Rilis ekstensi** dikelola admin di *Manajemen → Rilis Ekstensi*: unggah zip, isi nomor versi dan changelog, tandai "terbaru" atau "ditarik". Server menghitung checksum dan memastikan versi di `manifest.json` dalam zip sama dengan nomor yang diisi. Versi yang ditarik tidak bisa diunduh.
- Zip dibuat dari `apps/ut-modul-loader` oleh skrip rilis di repo. Skrip menolak membuat paket bila menemukan pola kunci, token, atau kredensial di berkas.
- Tahap lanjut (opsional): terbitkan ke Chrome Web Store sebagai *unlisted* dan tampilkan tautannya di halaman yang sama, dengan zip tetap sebagai cadangan. Tautan unlisted bisa diteruskan siapa saja, jadi ini tidak mengubah sifat pembatasan di atas.

**Halaman panduan** (konten dari berkas markdown di repo, mis. `docs/panduan-kontributor.md`, dirender di halaman yang sama dan ditautkan dari README ekstensi). Isi minimum:
1. **Prasyarat:** Chrome desktop, akun UT aktif, hak akses ke MK yang akan dikontribusikan.
2. **Pasang:** unduh dan ekstrak zip, buka `chrome://extensions`, aktifkan Mode pengembang, pilih *Muat yang belum dikemas* lalu pilih folder hasil ekstrak, sematkan ikon di toolbar. Sertakan cara memperbarui ke versi baru dan cara memeriksa checksum.
3. **Pakai:** login ke Library UT di Chrome sendiri, buka buku BMP di reader, klik ikon ekstensi, pilih modul, tunggu progres, ekspor ke Markdown. Data tersimpan lokal di komputer pengguna.
4. **Susun soal:** gunakan teks hanya sebagai bahan, tulis soal dan pembahasan dengan kata sendiri, cantumkan sitasi "Modul X KB Y (hlm. X.YY)", ikuti skema per jenis soal (dengan contoh JSON), lalu unggah lewat Impor JSON sebagai draf. Jelaskan aturan validator dan apa yang dicek peninjau.
5. **Aturan:** ringkasan §5 dalam bahasa sederhana. Jangan membagikan hasil ekspor atau teks modul, jangan mengunggahnya ke platform, jangan memakai sesi atau akun orang lain, jangan mengakali pembatasan reader.
6. **Pemecahan masalah:** reader tidak terbaca, ekstensi versi lama, halaman tidak termuat, dan cara melapor ke admin.

**Data (tambahan skema `apps/web`):**
- `contributor_applications` — `user_id`, `status` (`pending` / `approved` / `rejected` / `waitlisted` / `revoked`), `full_name`, `program_id` (nullable), `program_other` (nullable), `semester`, `contact_email` (nullable setelah dihapus), `whatsapp` (nullable), `allow_recontact` (boolean, bawaan false), `recontact_consented_at` (nullable), `contact_purged_at` (nullable), `terms_version`, `agreement_version`, `accepted_at`, `reviewed_by`, `reviewed_at`, `review_note`, timestamp. Isian dipotret saat diajukan: mengubah profil tidak mengubah permohonan, dan sebaliknya.
- `contributor_application_courses` — MK yang diusulkan pemohon (opsional).
- `contributor_courses` — pivot pengguna ↔ MK yang disetujui untuk dikontribusikan.
- `contributor_scope_requests` — permintaan tambahan cakupan dari kontributor yang sudah disetujui: `user_id`, `course_id`, `status` (`pending` / `approved` / `rejected`), `reviewed_by`, `review_note`, timestamp. Bila disetujui, menambah baris di `contributor_courses`.
- `users.terms_accepted_version` dan `users.terms_accepted_at` — persetujuan S&K umum saat registrasi. Alamat IP tidak disimpan (minimasi data) kecuali diputuskan lain.
- `extension_releases` — `version`, `file_path`, `sha256`, `size`, `changelog`, `status` (`latest` / `available` / `revoked`), `released_at`.
- `extension_downloads` — `user_id`, `release_id`, `created_at`.
- Tidak ada kolom untuk akses library UT. Tidak ada data akun UT, NIM, atau kredensial di bagian mana pun (§5). Nomor WhatsApp hanya ada di `contributor_applications` dan hanya terlihat admin.

**Kriteria penerimaan:**
- Registrasi meminta persetujuan S&K umum dan email pengguna terverifikasi lewat tautan sebelum bisa mengajukan permohonan kontributor.
- Formulir kontributor tidak bisa dikirim tanpa nama, program studi, semester, email konfirmasi yang sama persis dengan email akun, serta kedua persetujuan dicentang. Nomor WhatsApp opsional dan divalidasi formatnya bila diisi. Tidak ada kolom NIM atau data akun UT.
- Teks Perjanjian Kontributor tampil lengkap sebelum bisa dicentang dan memuat pernyataan bahwa soal bukan bocoran soal ujian sebenarnya.
- Satu pengguna hanya bisa punya satu permohonan berstatus menunggu.
- Permohonan baru memunculkan badge angka di menu admin, widget di dasbor, dan notifikasi database ke semua admin.
- Admin bisa menyetujui (dengan menetapkan cakupan MK), menolak (catatan wajib), atau memasukkan ke daftar tunggu. Semuanya tercatat di audit log dan pemohon diberi tahu.
- Izin dihubungi lagi tidak tercentang secara bawaan. Pemohon yang tidak mencentangnya tidak pernah menerima undangan lewat kontaknya, dan kontaknya dihapus setelah masa simpan. Pemohon yang mencentangnya bisa mencabut izin dari `/kontribusi`, dan kontaknya langsung dihapus.
- Admin bisa menyaring daftar tunggu per program studi dan MK, dan tombol undang hanya aktif untuk pemohon yang memberi izin.
- Keadaan kosong program studi atau MK tanpa bank soal menampilkan ajakan menjadi kontributor, dan tautannya mengisi program studi dan MK yang diminta.
- Papan peluang hanya menampilkan angka agregat permintaan di atas ambang yang dikonfigurasi. Tidak ada identitas atau kontak peminta yang terlihat oleh kontributor atau mahasiswa lain.
- Kontributor bisa mengajukan tambahan cakupan MK dari papan peluang, dan baru bisa mengajukan soal untuk MK itu setelah admin menyetujui.
- Laporan "Permintaan vs Pasokan" menandai MK dengan permintaan tinggi dan pasokan nol, dan bisa diekspor CSV.
- Pengguna yang meminta pemberitahuan melihat banner di beranda saat bank soal untuk MK itu tersedia.
- Persetujuan memberi peran `penyusun` dan membuka halaman Ekstensi & Panduan. Penolakan tidak mengubah peran dan pemohon boleh mengajukan ulang.
- Versi S&K dan Perjanjian yang disetujui tersimpan. Versi baru perjanjian mewajibkan persetujuan ulang sebelum mengajukan soal atau mengunduh.
- Data kontak pemohon (email kontak, WhatsApp) hanya terlihat admin, tidak oleh kontributor atau mahasiswa lain.
- Mahasiswa biasa tidak melihat menu atau tautan unduh, dan akses langsung ke URL unduhan ditolak (403) atau dialihkan.
- Kontributor yang disetujui melihat versi terbaru, checksum, changelog, dan panduan, bisa mengunduh, dan unduhannya tercatat.
- Pengguna yang belum menyetujui Perjanjian Kontributor versi terbaru diminta menyetujuinya sebelum bisa mengunduh.
- Admin bisa mengunggah rilis baru dan menarik rilis lama. Rilis yang ditarik tidak bisa diunduh.
- Mencabut peran kontributor langsung menutup akses halaman dan unduhan, tanpa menghapus soal yang sudah terbit.
- Kontributor hanya bisa mengajukan soal untuk MK yang disetujui.
- Tidak ada rute atau kolom yang menerima teks modul mentah. Impor hanya menerima skema soal.
- Paket zip tidak mengandung kunci, token, atau kredensial, dan skrip rilis menolak build yang melanggar.
- Uji otomatis mencakup akses per peran, pencatatan unduhan, penarikan versi, dan pencabutan peran.

**Pertanyaan terbuka (perlu diputuskan pemilik produk sebelum dikerjakan):**
- **Verifikasi:** cukup pernyataan diri ditambah tinjauan, atau wajib lolos satu paket soal contoh dulu.
- **Lisensi:** hak pakai apa yang diberikan kontributor ke platform, dan apakah soal boleh dipakai ulang pihak lain. Karena soal turunan dari BMP, perlu mekanisme takedown dan, jangka panjang, kerja sama resmi dengan UT.
- **Atribusi:** nama kontributor tampil di soal atau opsional.
- **Insentif:** diputuskan arahnya di §4.6 (poin kontribusi dengan buku besar sejak awal, penukaran menyusul). Pertanyaan terbuka tersisa ada di §4.6.
- **Distribusi:** zip dari server saja, atau juga Chrome Web Store *unlisted*.
- **Masa simpan kontak:** berapa lama email kontak dan nomor WhatsApp pemohon yang tidak memberi izin dihubungi lagi disimpan sebelum dihapus, dan berapa lama izin dihubungi lagi berlaku sebelum perlu dikonfirmasi ulang.
- **Teks hukum:** S&K umum dan Perjanjian Kontributor perlu ditulis dan ditinjau ringan sebelum formulir dibuka. Draf awal bisa disusun dari poin-poin di atas.
- **SMTP produksi:** akun email pengirim di hosting yang dipakai untuk verifikasi dan notifikasi.

**Di luar scope bagian ini:** verifikasi akses library UT, pengiriman otomatis dari ekstensi ke server, telemetri aktivitas baca di ekstensi, dan peninjauan sejawat antar kontributor (cukup alur review admin dulu).

### 4.6 Poin Kontribusi — fondasi

**Status (2026-12-07): fondasi sudah dibangun.** Nilai awal (bisa diubah admin di *Manajemen → Aturan Poin* tanpa deploy): pilihan ganda, jawaban ganda, sebab-akibat 10; kombinasi, benar/salah 15; esai 20; masa tunda 14 hari; batas 200 per hari dan 600 per minggu (minggu dimulai Senin). Tanpa kedaluwarsa (penukaran belum ada); papan peringkat, `bonus_kualitas`, dan `bonus_permintaan` belum dibangun. Masa tunda dan batas disimpan di `point_rules` sebagai `reason` `tunda_hari` / `batas_harian` / `batas_mingguan`. Soal yang terbit lalu dikembalikan ke draf, ditarik, atau dihapus membatalkan poinnya; diterbitkan ulang memberi poin lagi, tidak pernah dobel. Bila poin awal masih tertunda, baris pembatalannya ikut tertunda pada waktu yang sama.

Spesifikasi awal: yang dibangun sekarang hanya **perolehan dan pencatatan poin**. Penukaran poin (ke kredit akun atau masa langganan) sengaja ditunda karena model langganan belum diputuskan (bulanan atau top-up), tetapi rancangan di bawah dibuat agar tidak perlu diubah ketika penukaran ditambahkan.

**Mengapa sekarang:** poin yang tidak tercatat sejak kontributor pertama tidak bisa direkonstruksi. Mencatat sejak awal juga memberi data nyata (berapa soal terbit per kontributor, berapa yang ditarik) untuk menentukan nilai poin dan hadiah nanti.

**Prinsip:**
- **Poin atas hasil, bukan volume.** Poin hanya timbul dari soal yang lolos validasi otomatis *dan* diterbitkan admin lewat review (§4.3). Soal yang hanya diajukan tidak menghasilkan poin.
- **Tidak ada poin atas aktivitas ekstensi.** Jumlah halaman dibaca, modul diekspor, atau waktu pemakaian ekstensi tidak pernah dihitung. Ekstensi juga tidak mengukur hal itu. Insentif atas volume pengambilan teks akan mendorong perilaku yang dilarang §5.
- **Poin bukan uang.** Tidak bisa ditarik tunai, tidak bisa dipindahtangankan antar akun, tidak ada token kripto atau aset yang bisa diperdagangkan. Tidak ada hadiah tunai, barang fisik, atau voucher pihak ketiga; satu-satunya manfaat adalah di dalam platform. Poin dan kredit akun dimodelkan terpisah (lihat Penukaran).
- **Dapat dibatalkan.** Soal yang ditarik karena salah atau melanggar membatalkan poinnya lewat baris koreksi, bukan dengan menghapus riwayat.

**Aturan perolehan** (nilai disimpan di tabel konfigurasi, bukan di kode, sehingga bisa diubah admin tanpa deploy):
- `soal_terbit`: poin saat soal berstatus terbit, dengan bobot per jenis soal (objektif, kombinasi/analisis, essay).
- `bonus_kualitas` (opsional, tahap berikutnya): tambahan bila soal sudah dikerjakan minimal N kali dan tidak ada laporan salah.
- `bonus_permintaan` (opsional, diaktifkan admin): tambahan untuk soal pada MK berstatus permintaan tinggi yang belum punya bank soal (§4.5). Tetap hanya cair setelah soal terbit lewat review.
- Tidak ada poin untuk soal duplikat dalam satu MK (teks soal sama persis), soal yang ditolak, atau soal yang gagal validasi.
- Peninjau non-admin (bila suatu hari ada) bisa mendapat poin `review_selesai`. Belum berlaku selama review dilakukan admin.

**Aturan penarikan dan penundaan:**
- Poin yang baru diperoleh berstatus **tertunda** sampai `available_at` (waktu terbit + masa tunda, bawaan ditentukan pemilik produk). Masa tunda memberi ruang bagi temuan kesalahan atau keberatan pemegang hak sebelum poin bisa dipakai.
- Bila soal ditarik, dibuat baris negatif `soal_ditarik` sebesar poin awal. Saldo boleh menjadi negatif sementara.

**Batas anti-penyalahgunaan:**
- Batas poin per kontributor per hari dan per minggu (konfigurasi).
- Tidak ada poin atas review diri sendiri.
- Penyesuaian manual oleh admin wajib berisi alasan dan tercatat di audit log (§4.3).
- Satu orang satu akun adalah syarat dalam Perjanjian Kontributor. Platform tidak bisa memverifikasinya, jadi pelanggaran ditangani lewat pencabutan peran dan penarikan poin.

**Data (tambahan skema `apps/web`):**
- `point_ledger` — **hanya ditambah, tidak pernah diubah atau dihapus**: `user_id`, `delta` (bisa negatif), `reason` (`soal_terbit`, `bonus_kualitas`, `soal_ditarik`, `penyesuaian_admin`, kelak `penukaran`), `question_id` (nullable), `available_at`, `created_by` (nullable, untuk penyesuaian admin), `note`, `created_at`.
- `point_rules` — `reason`, `question_type` (nullable), `points`, `effective_from`, `active`. Perubahan nilai membuat baris baru agar riwayat aturan terjaga.
- Saldo tersedia = jumlah `delta` dengan `available_at <= sekarang`. Saldo tertunda = sisanya. Tidak ada kolom saldo yang bisa diedit.

**Tampilan:** halaman `/kontribusi` menampilkan saldo tersedia dan tertunda, serta riwayat dengan alasan dan tautan ke soalnya. Papan peringkat bersifat opsional dan default mati. Bila diaktifkan, kontributor harus ikut serta secara eksplisit.

**Admin:** laporan poin per kontributor (diperoleh, tertunda, dibatalkan), ekspor CSV, formulir penyesuaian manual dengan alasan wajib, dan pengelolaan `point_rules`.

**Penukaran (ditunda, dirancang netral terhadap model langganan):**
- **Kredit akun** adalah saldo pemakaian di dalam platform. Dimodelkan sebagai buku besar kedua (`credit_ledger`) yang juga hanya ditambah, terpisah dari poin.
- Penukaran poin menjadi kredit adalah satu transaksi atomik: satu baris negatif di `point_ledger` (`reason = penukaran`) dan satu baris positif di `credit_ledger`, dengan kurs dari konfigurasi yang berversi.
- Bila langganan bulanan: penukaran bisa berupa penambahan masa langganan (hari). Bila top-up: berupa penambahan kredit. Keduanya dicatat di `point_redemptions` (`user_id`, `type`, `points`, `payload`, `status`, `created_at`) sehingga tipe baru bisa ditambah tanpa mengubah buku besar.
- **Hanya penukaran internal.** Keputusan produk: tidak ada hadiah tunai, barang fisik, atau voucher pihak ketiga. Manfaat poin sepenuhnya berada di dalam platform (kredit akun dan masa langganan). Status penukaran di `point_redemptions` tetap dipakai untuk pencatatan dan koreksi.
- Syarat poin masuk ke Perjanjian Kontributor dan wajib disetujui kontributor: poin dan kredit hasil penukaran tidak bernilai tunai, tidak bisa dikembalikan menjadi uang, tidak dipindahtangankan, bisa dibatalkan saat pelanggaran, dan kemungkinan punya masa berlaku. Bila kredit juga bisa dibeli lewat top-up, kredit dari poin harus dibedakan dari kredit berbayar (mis. kolom `source` di `credit_ledger`) agar tidak ikut masuk perhitungan refund.

**Kriteria penerimaan (untuk bagian yang dibangun sekarang):**
- Soal dari kontributor yang diterbitkan admin menambah satu baris `soal_terbit` sesuai `point_rules` aktif, dengan `available_at` di masa depan sesuai masa tunda.
- Soal yang hanya diajukan, ditolak, atau tidak valid tidak menghasilkan poin.
- Menarik soal terbit menambah baris negatif dan tidak mengubah baris lama.
- Tidak ada rute atau perintah yang mengubah atau menghapus baris `point_ledger`.
- Batas harian dan mingguan berlaku. Soal duplikat dalam MK yang sama tidak mendapat poin.
- Penyesuaian manual wajib berisi alasan dan muncul di audit log.
- Kontributor hanya melihat poin miliknya. Mahasiswa biasa tidak melihat halaman poin.
- Tidak ada pencatatan atau poin yang berasal dari aktivitas ekstensi.
- Uji otomatis mencakup perolehan, penundaan, penarikan, batas, dan saldo tersedia vs tertunda.

**Pertanyaan terbuka (perlu diputuskan pemilik produk):**
- Nilai poin per jenis soal, dan lamanya masa tunda.
- Masa berlaku poin (tanpa kedaluwarsa, atau mis. 12 bulan).
- Model langganan (bulanan atau top-up) dan kurs poin ke kredit atau masa langganan.
- Batas biaya: berapa kredit atau hari langganan yang sanggup ditanggung platform dari penukaran poin.
- Apakah papan peringkat dibuka.
- **Tinjauan ringan atas syarat poin dan kredit** sebelum penukaran diaktifkan (bukan tinjauan penuh, karena tidak ada uang atau barang yang keluar). Risiko hukum dan pajak jauh lebih kecil dengan penukaran internal, tetapi tidak nol: kredit tetap bernilai bagi pengguna, dan soal turunan BMP tetap berada di wilayah hak cipta UT berapa pun bentuk imbalannya. Jalur jangka panjang yang paling aman tetap kerja sama resmi dengan UT.

**Di luar scope bagian ini:** penukaran itu sendiri, sistem langganan atau pembayaran, tingkatan/level kontributor, poin untuk mahasiswa non-kontributor, dan hadiah tunai, barang fisik, atau voucher pihak ketiga (tidak direncanakan).

### 4.7 Ekstensi untuk Kontributor — spesifikasi (belum dibangun)

**Status:** belum dibangun; spesifikasi untuk agent Mobimku. Dasarnya adalah tinjauan kode ekstensi v0.2.0 (7 Des 2026).

**Kondisi sekarang (v0.2.0):** ekstensi sudah ramah untuk membaca dan mengekspor modul. Popup menuntun per keadaan (bukan di situs UT, perlu muat ulang, belum login, di rak buku, di reader) dengan satu tombol utama per keadaan, ada progres cincin, pilih modul, simpan lokal, unduh Markdown, mode gelap, dan fokus keyboard yang terlihat. Yang belum ada untuk kontributor:
- Tidak ada hubungan ke platform. Izin host hanya Kotobee, jadi tidak ada tautan ke dasbor kontribusi, panduan, atau langkah sesudah ekspor.
- Tab **Diagnostik** berorientasi pengembang, bukan bantuan untuk pengguna.
- Tidak menampilkan versi terpasang dan tidak memberi tahu bila versinya ditarik atau sudah ada yang baru.
- Aksesibilitas masih tipis: tab hanya memakai `aria-selected` tanpa peran tab, toast belum `aria-live`, penanda status (✓, !, titik warna) tanpa teks pengganti.
- Panduan (`docs/panduan-kontributor.md`) hanya teks panjang di halaman platform, tanpa ringkasan "mulai cepat" dan tanpa tautan dari dalam ekstensi.

**Tujuan:** kontributor selalu tahu langkah berikutnya dari dalam popup, bisa menjangkau panduan dan dasbor dalam satu klik, dan tahu bila versinya perlu diperbarui, tanpa mengubah sifat ekstensi sebagai alat baca lokal.

**Prinsip (selaras §5, §4.5, §4.6):**
- Ekstensi tetap **alat baca lokal**. Tidak mengirim teks modul atau aktivitas baca ke server.
- **Tidak ada poin dari aktivitas ekstensi.** Jumlah modul diambil, halaman dibaca, atau waktu pemakaian tidak pernah dikirim dan tidak pernah dihitung.
- **Tidak menyimpan atau membaca token, cookie, atau kredensial** apa pun. Skrip rilis tetap menolak paket yang mengandung pola kunci, token, `document.cookie`, atau `chrome.cookies`.
- **Izin seminimal mungkin.** Setiap izin baru wajib dijustifikasi dan dicatat di changelog.

**Tahap 1 — Tab Kontribusi dan Bantuan (tanpa izin baru):**
- Navigasi popup menjadi **Modul | Tersimpan | Kontribusi | Bantuan**. Diagnostik pindah ke dalam Bantuan, di bagian "Pemecahan masalah".
- **Kontribusi:** tombol yang membuka halaman platform di tab baru: *Dasbor kontribusi* (`/kontribusi`), *Susun & impor soal* (panel), *Panduan lengkap* (`/kontribusi/ekstensi`), dan *Unduh versi terbaru*. Teks pendek menjelaskan bahwa status, poin, dan statistik kontribusi ada di dasbor (perlu login platform). Alamat platform disimpan di satu konstanta agar domain mudah diganti.
- **Kartu "Langkah berikut"** muncul setelah ekspor selesai: (1) tulis soal dengan kata sendiri disertai sitasi, (2) impor sebagai draf, (3) ajukan tinjauan. Tombol utamanya *Susun & impor soal* dan *Baca panduan*.
- **Bantuan:** versi terpasang, cek pembaruan, "Mulai cepat" tiga langkah, pemecahan masalah, dan tautan melapor ke admin.
- **Cek pembaruan:** ekstensi membandingkan versi di `manifest.json` dengan `GET /ekstensi/versi.json`. Berkas ini publik, tanpa login dan tanpa identitas pengguna, berisi `latest` dan daftar `revoked` (dari `extension_releases`, §4.5), dan hanya jalur ini yang diberi header CORS terbuka sehingga ekstensi tidak butuh izin host baru. Bila versi terpasang ada di `revoked`, popup menampilkan banner merah "Versi ini ditarik, segera perbarui" dengan tombol unduh. Bila ada versi lebih baru, banner informasi. Bila jaringan gagal, tidak ada gangguan pada pembacaan modul.

**Tahap 2 — Ringkasan akun hanya-baca (dikerjakan hanya bila prototipenya lolos):**
- Endpoint `GET /api/kontributor/ringkasan`, hanya baca, hanya JSON, memakai sesi platform yang sudah login di browser. Ekstensi tidak membaca nilai cookie dan tidak menyimpan token. Respons berisi `state` (`guest`, `not_contributor`, `pending`, `waitlisted`, `agreement_needed`, `contributor`), poin tersedia dan tertunda, jumlah soal per status (draf, ditinjau, terbit, perlu revisi atau ditolak), serta versi ekstensi terbaru dan yang ditarik. Respons tidak memuat NIM, kontak, WhatsApp, atau data mahasiswa lain.
- Tampilan di tab Kontribusi mengikuti `state`: `guest` → "Masuk ke UO Simulator"; `not_contributor` → "Daftar jadi kontributor"; `pending` → "Permohonan Anda sedang ditinjau"; `waitlisted` → "Anda di daftar tunggu"; `agreement_needed` → "Setujui perjanjian versi terbaru"; `contributor` → ringkasan poin dan statistik kontribusi beserta tombol aksi tahap 1.
- **Prasyarat:** prototipe untuk memastikan cookie sesi platform ikut terkirim dari ekstensi (SameSite, izin host, CORS dengan kredensial). Bila hanya bisa dicapai dengan menyimpan token di ekstensi, tahap 2 **dibatalkan** dan tahap 1 dianggap cukup. Token tersimpan di ekstensi tidak diperbolehkan.
- **Konsekuensi:** izin host `https://uo.glogor.com/*` ditambahkan (muncul peringatan saat pasang, perlu justifikasi, dicatat di changelog). Server mencatat akses seperti biasa tanpa mencatat apa pun tentang aktivitas baca. Hasil di-cache singkat di sisi ekstensi, dengan tombol *Segarkan*.

**Statistik:**
- **Statistik baca** (modul tersimpan, jumlah kata) tetap lokal, hanya informasi, tidak dikirim, tidak berpoin, dan tidak dikemas sebagai pencapaian yang mendorong volume.
- **Statistik kontribusi dan poin** hanya berasal dari server dan hanya bisa dibaca. Tidak ada yang dari ekstensi yang bisa mengubahnya.

**Aksesibilitas ekstensi (acuan WCAG 2.2 AA):**
- Tab memakai `role="tablist"`, `tab`, dan `tabpanel`, dengan `aria-selected`, navigasi panah kiri/kanan, dan fokus yang dikelola.
- Toast dan status progres memakai `aria-live="polite"`. Cincin progres memakai `role="progressbar"` dengan nilai.
- Penanda status (✓, !, titik warna) disertai teks. Informasi tidak boleh hanya disampaikan lewat warna.
- Kontras teks minimal 4,5:1 di mode terang dan gelap. Target klik minimal 24×24 px. Hormati `prefers-reduced-motion`.
- Semua aksi bisa dengan keyboard, urutan fokus logis, fokus terlihat (sudah ada).
- Popup tidak terpotong pada zoom 200%.

**Panduan yang mudah dijangkau:**
- Bagian **Mulai cepat** (lima langkah, dengan tangkapan layar atau GIF pendek dan teks alternatif) di bagian atas `docs/panduan-kontributor.md`, panduan lengkap di bawahnya. Bahasa sederhana, langkah bernomor, dan daftar periksa "sebelum mengunggah soal".
- **Pemecahan masalah** berformat gejala → penyebab → langkah.
- Dirender di `/kontribusi/ekstensi` dengan struktur judul dan daftar isi, nyaman dibaca di HP walau ekstensinya hanya untuk Chrome desktop.
- Tombol Bantuan di popup membuka panduan pada bagian yang relevan (anchor).
- Nomor versi panduan dan changelog mengikuti versi ekstensi, dan tampil di halaman yang sama.

**Distribusi dan Chrome Web Store:**
- **Pilot:** zip dari server (§4.5) untuk kontributor yang terkendali.
- **Kesiapan store (dikerjakan paralel, tanpa publikasi):** halaman kebijakan privasi publik (`/privasi-ekstensi`) yang menyatakan apa yang disimpan (lokal saja), apa yang tidak dikirim, dan bahwa tidak ada pelacakan. Pernyataan tujuan tunggal ("membaca modul yang dibuka pengguna dengan akunnya sendiri sebagai bahan belajar"). Justifikasi tiap izin. Materi listing (deskripsi, tangkapan layar, ikon). Semuanya disimpan di `docs/`.
- **Langkah berikutnya:** coba listing **Private** untuk kontributor (penguji tepercaya atau Google Group) agar pemasangan satu klik dan pembaruan otomatis. *Unlisted* bukan pembatas, karena siapa pun yang tahu URL-nya bisa memasang. Listing publik ditunda sampai hubungan dengan UT jelas.
- **Risiko yang diterima:** semua tingkat visibilitas melewati tinjauan yang sama. Kebijakan store melarang memfasilitasi akses tidak sah ke konten situs, seperti menembus pembatasan login. Ekstensi ini memakai sesi login pengguna sendiri, tetapi peninjau bisa mempertanyakan ekstensi yang mengambil teks dari reader perpustakaan. Hasil tinjauan tidak pasti, jadi siapkan penjelasan dan bukti bahwa kode tidak menyentuh kredensial.
- **Biaya dan kepemilikan:** akun pengembang berbiaya sekali bayar sebesar US$5, dan sebaiknya atas nama pemilik produk, bukan akun agent.
- Bila listing ditolak atau ditarik, jalur zip tetap menjadi cadangan.

**Data/server:** satu berkas publik `GET /ekstensi/versi.json` (tahap 1) dan, bila tahap 2 lolos prototipe, `GET /api/kontributor/ringkasan`. Tidak ada tabel baru.

**Kriteria penerimaan (tahap 1, aksesibilitas, panduan, kesiapan store):**
- Popup punya tab Modul, Tersimpan, Kontribusi, dan Bantuan. Diagnostik tidak lagi menjadi tab utama.
- Setiap tombol di tab Kontribusi membuka halaman yang benar di tab baru.
- Kartu "Langkah berikut" muncul setelah ekspor selesai.
- Cek pembaruan: versi yang ditarik menampilkan banner merah, versi lebih lama dari terbaru menampilkan banner informasi, dan kegagalan jaringan tidak mengganggu.
- `versi.json` publik, tanpa data pengguna, dan CORS terbuka hanya untuk jalur itu.
- `manifest.json` tidak menambah izin pada tahap 1 (diperiksa lewat selisih manifest).
- Skrip rilis tetap lulus dan paket tidak mengandung pola kunci, token, atau kredensial.
- Aksesibilitas: seluruh popup bisa dioperasikan dengan keyboard, pembaca layar membacakan tab, progres, dan toast, kontras memenuhi AA di mode terang dan gelap, dan tampilan tidak terpotong pada zoom 200%.
- Panduan punya Mulai cepat dan Pemecahan masalah, dan tombol Bantuan membuka bagian yang relevan.
- Halaman kebijakan privasi, pernyataan tujuan tunggal, dan justifikasi izin ada di repo.
- **Bila tahap 2 dikerjakan:** ringkasan menampilkan `state` yang benar untuk keenam kondisi, tidak ada token atau cookie yang disimpan atau dibaca ekstensi, respons tidak memuat kontak atau data mahasiswa lain, dan ekstensi tetap bisa membaca modul saat belum login atau tanpa jaringan.

**Pertanyaan terbuka (perlu diputuskan pemilik produk):**
- Lanjut ke tahap 2 atau cukup tahap 1 setelah pilot.
- Siapa pemilik akun pengembang Chrome Web Store dan kapan didaftarkan.
- Siapa yang membuat tangkapan layar dan GIF untuk panduan (butuh tampilan nyata).
- **Nama ekstensi.** "UT Modul Loader" bisa disangka alat resmi UT. Pertimbangkan nama yang jelas independen, terutama sebelum masuk store.

**Di luar scope bagian ini:** pengiriman otomatis dari ekstensi ke server, telemetri aktivitas baca, penyimpanan token di ekstensi, listing publik, dan dukungan HP.

### 4.8 Afiliasi & Atribusi Undangan — fondasi (belum dibangun)

**Status:** belum dibangun; spesifikasi untuk agent Mobimku. Yang dibangun sekarang hanya **kode undangan dan hubungan pengundang ↔ akun yang diundang**. Trial untuk penerima, imbalan untuk pengundang, dan sistem pembelian belum diputuskan dan dibahas terpisah (roadmap (K)). Skemanya sengaja netral agar bagian itu bisa ditambahkan atau diubah tanpa membongkar fondasi ini.

**Tujuan:** untuk keperluan pemasaran, setiap akun bisa mengundang orang lain lewat kode atau tautan, dan sistem mencatat dengan rapi siapa yang mengundang siapa, dari kode apa, dan dari kampanye mana. Admin bisa melihat dan mengelola datanya.

**Prinsip:**
- **Hanya atribusi.** Bagian ini tidak memberi manfaat apa pun (trial, kredit, poin, diskon) dan tidak menanam angka atau aturan imbalan di skema.
- **Hubungan undangan bersifat satu arah dan tetap.** Satu akun punya paling banyak satu pengundang. Pengguna tidak bisa mengubahnya sendiri. Undangan diri sendiri dan siklus ditolak. Hanya satu tingkat: tidak ada rantai pengundang bertingkat di laporan maupun skema.
- **Privasi.** Pengundang hanya melihat angka agregat, bukan identitas. Akun yang diundang diberi tahu bahwa ia bergabung lewat undangan. Tidak ada pelacak pihak ketiga, tidak ada sidik jari perangkat, dan alamat IP tidak disimpan pada atribusi.
- **Selaras §5.** Tidak ada NIM atau data akun UT. Materi pemasaran tidak boleh menyiratkan afiliasi resmi dengan UT atau menjanjikan hasil ujian atau "bocoran soal".

**Jenis kode:**
- **Personal:** satu per pengguna, dibuat otomatis saat pertama membuka halaman Undang. Formatnya acak dan sulit ditebak (mis. `UO-XXXXXX`), tanpa karakter yang mudah tertukar (0/O, 1/I), dan tidak peka huruf besar-kecil.
- **Kampanye:** dibuat admin untuk komunitas, kampus, atau kampanye tertentu. Berisi nama, label sumber, batas penggunaan (opsional), masa berlaku (opsional), status aktif, dan pemilik opsional (pengguna mitra) agar angkanya bisa dilihat pemilik.

**Pencatatan atribusi:**
1. Tautan `/daftar?ref=KODE` dan tautan pendek `/r/KODE` yang mengalihkan ke sana. Kode disimpan sementara di sesi first-party sampai registrasi selesai, dengan batas waktu yang dikonfigurasi.
2. Form registrasi punya kolom "Kode undangan (opsional)". Kolom terisi otomatis dari tautan dan bisa diubah atau dikosongkan.
3. Setelah registrasi berhasil, dibuat satu baris `referrals`. Kode yang tidak valid, nonaktif, kedaluwarsa, atau kuotanya habis **tidak menggagalkan registrasi**. Akun tetap dibuat tanpa atribusi, dengan pesan yang jelas.
4. Pengguna yang belum punya pengundang bisa memasukkan kode dari halaman profil **sekali saja** dan hanya dalam jendela waktu sejak mendaftar (nilai dikonfigurasi).
5. Ditolak: kode milik diri sendiri, kode dari akun yang sendiri diundang oleh akun ini (mencegah siklus), dan akun yang sudah punya pengundang.
6. Admin bisa melekatkan atau memindahkan pengundang secara manual dengan alasan wajib (mis. koreksi), tercatat di audit log.

**Model data (tambahan skema `apps/web`):**
- `referral_codes` — `code` (unik, huruf besar), `type` (`personal` / `campaign`), `user_id` (nullable; pemilik untuk kode personal, pemilik mitra untuk kampanye), `label`, `source_note`, `max_uses` (nullable), `expires_at` (nullable), `active`, `created_by` (nullable), timestamp.
- `referrals` — `invitee_id` (**unik**, satu pengundang per akun), `inviter_id` (nullable, kosong bila kodenya kampanye tanpa pemilik), `code_id`, `attributed_via` (`link` / `form` / `profile` / `admin`), `attributed_at`, `status` (`active` / `void`), `voided_by`, `voided_at`, `void_reason`. Ada batasan `inviter_id` ≠ `invitee_id`.
- Tidak ada kolom imbalan, trial, atau pembelian. Bila kelak ada, tabel terpisah (mis. `referral_rewards`) mengacu ke `referrals.id`.

**Tampilan pengguna:**
- Halaman **Undang teman** (`/undang`): kode personal, tautan, tombol salin dan bagikan (WhatsApp atau salin teks), dan angka "N teman mendaftar". Penjelasan singkat tentang apa yang terjadi saat teman mendaftar, dan bahwa manfaat, bila ada, akan diumumkan lebih dulu. Tidak menjanjikan imbalan.
- Akun yang diundang melihat di profil bahwa ia bergabung lewat undangan. Nama pengundang tidak ditampilkan. Untuk kode kampanye, yang ditampilkan hanya labelnya.
- Syarat & Ketentuan mendapat klausul kode undangan: pengundang bisa mendapat manfaat di masa depan, dan yang dibagikan hanya hubungan undangan, bukan identitas atau riwayat latihan. Perubahan ini menaikkan versi S&K.

**Admin (*Manajemen → Afiliasi*):**
- Kelola kode kampanye (buat, ubah, nonaktifkan) dan nonaktifkan kode personal bila disalahgunakan.
- Daftar atribusi dengan filter per kode, pengundang, sumber, dan tanggal.
- Laporan per kode dan per kampanye: pendaftar, email terverifikasi (bila verifikasi aktif), dan yang sudah mengerjakan minimal satu sesi. Ekspor CSV.
- Aksi **Batalkan atribusi** (alasan wajib) yang tercatat di audit log.
- Tanda kecurigaan: jumlah pendaftaran per kode per jam melewati ambang (dikonfigurasi). Hanya penanda untuk ditinjau admin, tidak memblokir otomatis.
- Opsional tahap berikutnya: halaman ringkas hanya-baca bagi pemilik kampanye untuk melihat angka kampanyenya sendiri.

**Anti-penyalahgunaan (fondasi):**
- Kode acak dengan panjang cukup. Percobaan kode dibatasi lajunya. Kode salah memberi pesan generik.
- Percobaan melekatkan kode dari profil dan registrasi dibatasi lajunya.
- Sebagai arah ke depan, bukan implementasi sekarang: imbalan hanya boleh cair setelah pembayaran nyata, bukan saat pendaftaran.

**Kriteria penerimaan:**
- Pengguna yang login mendapat kode personal yang unik dan tautan yang bisa disalin.
- Registrasi lewat tautan, `/r/KODE`, atau kolom kode melekatkan tepat satu baris `referrals`, dan satu akun tidak bisa punya dua pengundang.
- Kode yang tidak valid, nonaktif, kedaluwarsa, atau kuotanya habis tidak menggagalkan registrasi dan tidak melekatkan apa pun.
- Undangan diri sendiri dan siklus ditolak.
- Kode dari profil hanya bisa dimasukkan sekali, dalam jendela waktu yang dikonfigurasi, dan hanya bila belum punya pengundang.
- Pengundang hanya melihat angka agregat, tanpa identitas atau riwayat akun yang diundang.
- Admin bisa membuat dan menonaktifkan kode kampanye, melihat atribusi, mengekspor CSV, membatalkan atribusi dengan alasan wajib (tercatat di audit log), dan melihat tanda kecurigaan.
- Skema tidak memuat kolom imbalan, trial, atau pembelian, dan tidak menghalangi penambahannya kelak.
- Tidak ada pelacak pihak ketiga, dan satu-satunya penyimpanan di browser adalah sesi first-party untuk kode sementara.
- S&K memuat klausul kode undangan dan versinya naik.
- Uji otomatis mencakup atribusi lewat tautan, form, profil, dan admin, penolakan undangan diri sendiri dan siklus, kuota dan kedaluwarsa, pembatalan atribusi, privasi angka agregat, dan otorisasi per peran.

**Pertanyaan terbuka (perlu diputuskan pemilik produk):**
- Panjang jendela waktu untuk memasukkan kode setelah mendaftar, dan batas waktu penyimpanan kode sebelum registrasi.
- Siapa yang boleh mengundang: semua pengguna, atau hanya yang emailnya terverifikasi (bergantung pada SMTP produksi).
- Apakah kode kampanye boleh dimiliki mitra yang bisa melihat angkanya.
- Apakah kode personal boleh dikustomisasi (kode "keren" rawan disalahgunakan, jadi saya sarankan tidak).
- Definisi "aktif" pada laporan (mis. sudah mengerjakan minimal satu sesi).
- Teks klausul S&K, dan apakah perubahannya meminta persetujuan ulang.

**Di luar scope bagian ini:** trial untuk penerima, imbalan untuk pengundang, kredit, pembelian, langganan, komisi tunai, skema berjenjang, sidik jari perangkat, dan email pemberitahuan.

## 5. Batasan Keras (Non-Negotiable)

Ini bukan preferensi desain — ini syarat yang tidak boleh dilanggar oleh fitur apa pun ke depannya, termasuk oleh AI assistant yang melanjutkan pengembangan:

1. **Tidak pernah** meminta atau menyimpan password/kredensial UT mahasiswa.
2. **Tidak pernah** mengambil cookie/token sesi, memanggil endpoint backend Kotobee secara langsung, atau mengakali DRM/pembatasan akses.
3. **Tidak pernah** menggunakan accesskey/serial number Kotobee milik akun institusi (UT) untuk fetch modul — walau accesskey itu "terlihat" dari traffic jaringan sesi mahasiswa sendiri.
4. **Tidak pernah** menyimpan atau membagikan teks mentah BMP secara terpusat (database bersama, cache lintas-mahasiswa, dll). Yang boleh disimpan dan dibagikan hanya **karya turunan**: soal, kunci jawaban, pembahasan, rujukan halaman — disusun oleh pembaca yang memang berhak atas akses tersebut.
5. Pembacaan modul (oleh `ut-modul-loader` atau browser manual) selalu lewat **sesi login milik pembaca sendiri**, satu per satu, bukan server yang menarik modul atas nama banyak pengguna sekaligus.
6. Jika suatu saat dibutuhkan akses modul yang lebih cepat/terpusat, satu-satunya jalur sah adalah **kerja sama resmi/lisensi API dari UT**, bukan rekayasa teknis di sisi klien untuk menutupi gap itu.

Rasional: UU No. 27/2022 (PDP), hak cipta UT atas BMP, dan syarat akses perpustakaan digital UT yang personal & tidak dapat dipindahtangankan. Lihat juga `README.md` untuk ringkasan ke pengguna.

## 6. Roadmap / Open Questions

Status per 2026-12-07:

- **(A) Alat authoring** — *sebagian*: alur pembuatan soal sudah lewat panel (form per jenis, impor JSON sebagai draf, review). Yang belum: mempercepat `ut-modul-loader` dan alur pembuatan soal dari teks yang diekstrak, supaya menambah MK baru atau menggenapkan bank soal existing (lihat §4.1) lebih cepat.
- ~~**(B) Skema SaaS**~~ — **selesai** (`apps/web`, lihat §4.1 mode server): database (akun mahasiswa terpisah dari akun UT, enrolment MK, bank soal, histori per pengguna) + alur "pilih MK → langsung simulasi" dengan gating akses per mahasiswa.
- ~~**(C) Rotasi & remedial**~~ — **selesai** (lihat §4.1).
- ~~**(D) Admin Dashboard**~~ — **selesai** (lihat tabel status §4.3). Catatan asli: Logisnya menyusul setelah (A) atau bersamaan dengan (B), karena fitur CRUD bank soal & review kontributor baru benar-benar perlu begitu penyusunan soal tidak lagi dikerjakan manual lewat script sekali-jalan seperti sekarang.

- ~~**(E) Profil pengguna & rekomendasi MK**~~ — **selesai** (lihat §4.4). Prasyarat skala ke banyak program studi dan semester.
- **(F) Akun kontributor & akses ekstensi** — *selesai; formulir menunggu teks Perjanjian final dan SMTP untuk email* (§4.5): verifikasi email dan S&K saat registrasi, formulir permohonan kontributor (nama, program studi, semester, kontak, S&K + Perjanjian Kontributor) dengan notifikasi dan persetujuan di dasbor admin, penghubung dari permintaan bank soal (ajakan di keadaan kosong, papan peluang, laporan Permintaan vs Pasokan), halaman Ekstensi & Panduan dengan unduhan terkendali, rilis ekstensi yang dikelola admin. Pertanyaan terbuka di §4.5 (verifikasi, lisensi, atribusi, distribusi) perlu dijawab pemilik produk sebelum implementasi. Ini jalur skala bank soal ke program studi lain, melengkapi (A).
- **(G) Poin kontribusi — fondasi** — *selesai* (§4.6; bonus dan papan peringkat belum): buku besar poin yang hanya ditambah, aturan perolehan dan penarikan, tampilan saldo kontributor, laporan admin. Dikerjakan bersama atau segera setelah (F), karena poin hanya timbul dari soal kontributor yang terbit.
- **(H) Penukaran poin** — *ditunda* sampai model langganan (bulanan atau top-up) dan batas biaya diputuskan, serta syarat poin dan kredit ditinjau ringan. Hanya penukaran internal (kredit akun, masa langganan); tidak ada hadiah tunai, barang, atau voucher pihak ketiga. Rancangan datanya sudah disiapkan di §4.6 agar (G) tidak perlu diubah.
- **(I) Ekstensi untuk kontributor** — *belum dikerjakan* (spesifikasi di §4.7). **Tahap 1** (tab Kontribusi dan Bantuan, kartu langkah berikut, cek pembaruan lewat `versi.json`, aksesibilitas, panduan mulai cepat, kesiapan store) tidak butuh izin baru dan bisa langsung dikerjakan. **Tahap 2** (ringkasan akun hanya-baca) menunggu prototipe cookie sesi dan dibatalkan bila butuh token tersimpan. Listing Chrome Web Store (Private) ditunda sampai berkas kesiapan siap dan akun pengembang tersedia.
- **(J) Afiliasi & atribusi undangan — fondasi** — *belum dikerjakan* (spesifikasi di §4.8): kode personal dan kampanye, tautan undangan, pelekatan pengundang ↔ akun yang diundang, halaman Undang teman, laporan dan pengelolaan di admin. Tidak bergantung pada pembayaran dan bisa langsung dikerjakan.
- **(K) Manfaat afiliasi** — *ditunda*: trial untuk penerima kode dan imbalan untuk pengundang saat pengguna yang diundang membeli langganan atau kredit. Bergantung pada batas fitur gratis dan berbayar, model langganan atau top-up, dan sistem pembayaran (H). Imbalan tetap hanya internal (kredit akun atau masa langganan). Aturan dan angkanya masih bisa berubah dan diputuskan terpisah.

## 7. Kriteria Sukses

- Mahasiswa bisa menyelesaikan simulasi penuh untuk 6 MK dengan soal yang relevan dan rujukan modul yang bisa ditelusuri ulang.
- Tidak ada satu pun fitur yang melanggar §5 — termasuk di Admin Dashboard.
- Histori pengerjaan tersimpan dan bisa diakses lintas device oleh mahasiswa yang sama.
- Begitu Admin Dashboard ada: perubahan bank soal lewat dashboard selalu tercatat di audit log, dan tidak ada jalur di dashboard yang menyimpan/menampilkan teks modul mentah.
- Begitu §4.4 ada: pengguna dari program studi mana pun langsung melihat MK relevan tanpa pencarian manual, dan permintaan bank soal yang belum tersedia terekam untuk admin.
- Begitu §4.5 ada: mahasiswa yang punya akses modul bisa menjadi kontributor, mendapat ekstensi dan panduan dari akunnya sendiri, dan soal yang mereka ajukan melewati review sebelum terbit. Tidak ada teks modul mentah yang masuk ke server dan tidak ada kredensial di paket ekstensi.
- Begitu §4.6 ada: setiap soal kontributor yang terbit tercatat sebagai poin di buku besar yang tidak bisa diubah, poin ditarik bila soal ditarik, dan tidak ada poin yang berasal dari aktivitas pengambilan modul.
- Begitu §4.7 ada: kontributor tahu langkah berikutnya dari dalam popup, bisa menjangkau panduan dan dasbor dalam satu klik, diberi tahu bila versinya ditarik, dan ekstensi tetap tidak mengirim teks modul atau aktivitas baca ke server serta tidak menyimpan token atau kredensial.
- Begitu §4.8 ada: setiap akun bisa mengundang lewat kode atau tautan, setiap akun yang diundang tercatat tepat satu pengundang dan satu kode, admin bisa melihat dan membatalkan atribusi, dan pengundang tidak pernah melihat identitas akun yang diundang.
