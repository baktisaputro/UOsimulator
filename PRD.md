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

**Fitur:** pemilihan modul per buku, progres pengambilan (badge toolbar + ring di popup), penyimpanan lokal per buku, ekspor ke Markdown, tombol pintas ke halaman Library UT.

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

Peran: `admin` (semua), `penyusun` (menyusun & mengajukan soal; tidak melihat data mahasiswa), `mahasiswa` (hanya simulator).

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

**Keadaan kosong (program studi belum punya bank soal):** tampilkan "Bank soal untuk program studi ini belum tersedia" dengan tombol "Beri tahu saya saat siap". Klik menyimpan satu baris `course_requests`. Ini sinyal permintaan nyata untuk admin.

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

Status per 2026-12-05:

- **(A) Alat authoring** — *sebagian*: alur pembuatan soal sudah lewat panel (form per jenis, impor JSON sebagai draf, review). Yang belum: mempercepat `ut-modul-loader` dan alur pembuatan soal dari teks yang diekstrak, supaya menambah MK baru atau menggenapkan bank soal existing (lihat §4.1) lebih cepat.
- ~~**(B) Skema SaaS**~~ — **selesai** (`apps/web`, lihat §4.1 mode server): database (akun mahasiswa terpisah dari akun UT, enrolment MK, bank soal, histori per pengguna) + alur "pilih MK → langsung simulasi" dengan gating akses per mahasiswa.
- ~~**(C) Rotasi & remedial**~~ — **selesai** (lihat §4.1).
- ~~**(D) Admin Dashboard**~~ — **selesai** (lihat tabel status §4.3). Catatan asli: Logisnya menyusul setelah (A) atau bersamaan dengan (B), karena fitur CRUD bank soal & review kontributor baru benar-benar perlu begitu penyusunan soal tidak lagi dikerjakan manual lewat script sekali-jalan seperti sekarang.

- ~~**(E) Profil pengguna & rekomendasi MK**~~ — **selesai** (lihat §4.4). Prasyarat skala ke banyak program studi dan semester.

## 7. Kriteria Sukses

- Mahasiswa bisa menyelesaikan simulasi penuh untuk 6 MK dengan soal yang relevan dan rujukan modul yang bisa ditelusuri ulang.
- Tidak ada satu pun fitur yang melanggar §5 — termasuk di Admin Dashboard.
- Histori pengerjaan tersimpan dan bisa diakses lintas device oleh mahasiswa yang sama.
- Begitu Admin Dashboard ada: perubahan bank soal lewat dashboard selalu tercatat di audit log, dan tidak ada jalur di dashboard yang menyimpan/menampilkan teks modul mentah.
- Begitu §4.4 ada: pengguna dari program studi mana pun langsung melihat MK relevan tanpa pencarian manual, dan permintaan bank soal yang belum tersedia terekam untuk admin.
