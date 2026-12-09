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

**Distribusi:** ke kontributor yang sudah disetujui, lewat halaman Ekstensi & Panduan di akun mereka (lihat §4.5). Ekstensi tidak berisi kunci atau kredensial apa pun. Sejak 0.4.0 ekstensi bisa mengirim **soal** (bukan teks modul) ke akun kontributor yang menyambungkannya; lihat §4.5 "Kirim soal dari ekstensi".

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

**Status implementasi:** onboarding `/profil` setelah daftar (bisa dilewati), halaman `/mata-kuliah` diurutkan menurut lima tingkat rekomendasi dengan pencarian, kolom "Cari mata kuliah lain" di beranda mahasiswa (katalog yang sama dengan beranda tamu; MK siap langsung bisa ditambahkan lewat `POST /mata-kuliah/tambah`, MK yang belum siap diarahkan ke "Beri tahu saya" atau ke profil bila program studi belum diisi), keadaan kosong + "Beri tahu saya" (per prodi dan per MK), admin *Konten → Program Studi* (katalog + pemetaan MK, semester saran, MK umum), *Manajemen → Permintaan Bank Soal* (ekspor CSV), dan tabel pengguna per prodi di dasbor. Katalog awal berisi 14 program studi (hanya Ilmu Administrasi Bisnis yang sudah punya bank soal); kode & daftarnya perlu dicek/dilengkapi admin. Profil (prodi/semester) disimpan terpisah dari enrolment: mengubah profil tidak mengubah MK yang sedang diambil.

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
- **Ekstensi tidak pernah mengirim teks modul ke server.** Alurnya selalu: baca di sesi sendiri → ekspor lokal → susun soal dengan kata sendiri → kirim **soal** sebagai draf, lewat tab Kontribusi di ekstensi (sejak 0.4.0) atau Impor JSON / Soal baru di panel. Server hanya menerima skema soal, tidak pernah teks modul mentah (§5.4).
- **Kirim soal dari ekstensi (0.4.0, keputusan pemilik produk 2026-12-09).** Tujuannya: kontributor non-teknis tidak perlu membuka panel, memasang 2FA, dan mengunggah berkas lewat dialog. Aturannya:
  - *Sambungan sekali klik.* Kontributor yang sudah menyetujui perjanjian menekan **Sambungkan ekstensi** di `/kontribusi/sambungkan` (POST + CSRF). Server membuat kode acak `uoe_…` dan hanya menyimpan hash SHA-256-nya (tabel `extension_tokens`). Skrip ekstensi yang hanya aktif di halaman itu menyimpan kode ke penyimpanan lokal, lalu menghapusnya dari halaman. Cara manual: salin kode. Kode berlaku 90 hari, maksimal 5 sambungan aktif per akun, dan bisa diputus dari ekstensi atau dari `/kontribusi`.
  - *API tanpa sesi.* `GET /api/ekstensi/saya`, `POST /api/ekstensi/soal`, `DELETE /api/ekstensi/sambungan`, dengan Bearer, tanpa cookie, sesi, atau CSRF, dan dibatasi laju. Kode langsung tak berlaku bila peran kontributor dicabut. Kiriman ditolak bila perjanjian versi terbaru belum disetujui atau MK di luar cakupan.
  - *Hanya skema soal.* Ekstensi hanya mengirim `{code, review, questions}`. Server menolak per soal bila ada kolom di luar skema atau teks melebihi batas panjang (mis. pertanyaan 2000, pembahasan 3000 karakter), agar tempelan modul tidak lolos. Maksimal 200 soal / 1 MB per kiriman. Soal masuk sebagai draf milik pengirim. Bila "Langsung ajukan tinjauan" dicentang, soal yang strukturnya lengkap langsung berstatus Perlu ditinjau; terbit tetap keputusan admin. Respons per soal: masuk / dilewati (ID sudah ada) / ditolak, beserta alasan dalam bahasa awam. ID kosong dibuat otomatis.
  - *Pemeriksaan rilis.* Paket tetap ditolak bila ada kredensial tertanam (nilai Authorization literal, kode `uoe_` literal, `document.cookie`, `chrome.cookies`). Header yang dirakit saat berjalan dari kode milik pengguna diperbolehkan.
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

**Status (7 Des 2026):** **tahap 1 sudah dibangun** sebagai ekstensi **0.3.0** (PR feat/ekstensi-tahap1). Isinya:
- Tab Modul, Tersimpan, Kontribusi, dan Bantuan, dengan peran tablist, panah, dan Home/End. Diagnostik pindah ke Bantuan.
- Kartu "Langkah berikut" setelah ekspor.
- Cek pembaruan lewat `GET /ekstensi/versi.json` (publik, CORS hanya di jalur itu, tanpa cookie). Banner merah untuk versi ditarik dan banner info untuk versi baru; kegagalan jaringan diam.
- Aksesibilitas: progres dan toast dibacakan pembaca layar, penanda status bertulisan.
- Panduan dengan "Mulai cepat", "Pemecahan masalah" (gejala → penyebab → langkah), dan daftar isi beranchor.
- Halaman `/privasi-ekstensi` dan `docs/ekstensi-store.md` (tujuan tunggal, justifikasi izin, materi listing).
- **Izin manifest tidak berubah.**

Yang belum: tangkapan layar atau GIF nyata, tahap 2 (menunggu keputusan dan prototipe), nama ekstensi, dan akun Chrome Web Store.

Dasar spesifikasi: tinjauan kode ekstensi v0.2.0 (7 Des 2026).

**Kondisi sekarang (v0.2.0):** ekstensi sudah ramah untuk membaca dan mengekspor modul. Popup menuntun per keadaan (bukan di situs UT, perlu muat ulang, belum login, di rak buku, di reader) dengan satu tombol utama per keadaan, ada progres cincin, pilih modul, simpan lokal, unduh Markdown, mode gelap, dan fokus keyboard yang terlihat. Yang belum ada untuk kontributor:
- Tidak ada hubungan ke platform. Izin host hanya Kotobee, jadi tidak ada tautan ke dasbor kontribusi, panduan, atau langkah sesudah ekspor.
- Tab **Diagnostik** berorientasi pengembang, bukan bantuan untuk pengguna.
- Tidak menampilkan versi terpasang dan tidak memberi tahu bila versinya ditarik atau sudah ada yang baru.
- Aksesibilitas masih tipis: tab hanya memakai `aria-selected` tanpa peran tab, toast belum `aria-live`, penanda status (✓, !, titik warna) tanpa teks pengganti.
- Panduan (`docs/panduan-kontributor.md`) hanya teks panjang di halaman platform, tanpa ringkasan "mulai cepat" dan tanpa tautan dari dalam ekstensi.

**Tujuan:** kontributor selalu tahu langkah berikutnya dari dalam popup, bisa menjangkau panduan dan dasbor dalam satu klik, dan tahu bila versinya perlu diperbarui, tanpa mengubah sifat ekstensi sebagai alat baca lokal.

**Prinsip (selaras §5, §4.5, §4.6):**
- Ekstensi tetap **alat baca lokal**. Tidak mengirim teks modul atau aktivitas baca ke server. Satu-satunya data pengguna yang dikirim adalah soal yang dipilih kontributor sendiri (§4.5, 0.4.0).
- **Tidak ada poin dari aktivitas ekstensi.** Jumlah modul diambil, halaman dibaca, atau waktu pemakaian tidak pernah dikirim dan tidak pernah dihitung.
- **Tidak menyimpan atau membaca cookie atau kredensial UT** apa pun. Satu-satunya kunci yang disimpan adalah kode sambungan UO Simulator yang dibuat kontributor sendiri (§4.5, 0.4.0). Skrip rilis tetap menolak paket yang mengandung kunci tertanam, kode `uoe_` literal, `document.cookie`, atau `chrome.cookies`.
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

**Status (7 Des 2026):** fondasi **sudah dibangun** (PR feat/afiliasi), dan tetap hanya atribusi tanpa imbalan. Yang tersedia:
- Kode personal `UO-XXXXXX` yang dibuat saat halaman `/undang` pertama dibuka, dan kode kampanye `K-XXXXXXXX` yang dibuat admin.
- Atribusi lewat `/r/KODE` atau `/daftar?ref=` (sesi first-party), lewat kolom "Kode undangan (opsional)" di pendaftaran, dan lewat profil (sekali, dalam jendela waktu tertentu).
- Lekatkan atau pindahkan pengundang oleh admin, dengan alasan wajib.
- Penolakan untuk undangan diri sendiri dan siklus.
- Kode yang tidak berlaku tidak menggagalkan pendaftaran.
- *Manajemen → Afiliasi: Kode* (laporan pendaftar, terverifikasi, dan aktif minimal 1 sesi; nonaktifkan; CSV; tanda kecurigaan) dan *Afiliasi: Atribusi* (filter, batalkan dengan alasan, CSV). Semua aksi tercatat di audit log.
- Notifikasi "Teman Anda mendaftar" lewat `Notifier`.
- S&K §5 "Kode undangan", dengan versi naik ke 2026-12-08. Versi ini dicatat untuk pendaftar baru tanpa memaksa pengguna lama menyetujui ulang, karena tidak ada kewajiban baru, dan perubahannya diumumkan lewat pengumuman 30 hari.

Nilai bawaan di `config/afiliasi.php`: sesi 7 hari, jendela profil 7 hari, ambang kecurigaan 10 per jam. Semua pengguna boleh mengundang, kode personal tidak bisa dikustomisasi, dan "aktif" berarti minimal 1 sesi.

**Catatan awal:** Yang dibangun sekarang hanya **kode undangan dan hubungan pengundang ↔ akun yang diundang**. Trial untuk penerima, imbalan untuk pengundang, dan sistem pembelian belum diputuskan dan dibahas terpisah (roadmap (K)). Skemanya sengaja netral agar bagian itu bisa ditambahkan atau diubah tanpa membongkar fondasi ini.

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
- Ajakan lembut "Belajar bersama?" di dalam aplikasi (halaman hasil, beranda) mengarah ke halaman ini. Spesifikasinya ada di §4.9.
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

### 4.9 Berbagi Akun & Keamanan Akun — kebijakan tahap awal (belum dibangun)

**Status (7 Des 2026):** tahap awal **sudah dibangun**: A lebih dulu, lalu B, B2, D, dan E di PR feat/keamanan-akun.
- **B:** kartu "Belajar bersama?" di beranda (setelah ada riwayat), halaman hasil, dan `/undang`. Kartu membawa tautan `/r/KODE`, teks manfaat dari `simulator.invite.benefit_copy` (netral), jeda 14 hari setelah ditutup (localStorage), dan penghitung agregat `invite_prompt_stats`.
- **B2:**
  - `device_activity` (per akun, `device_id`, hari) dan `account_signals` (angka saja), dievaluasi lewat cron harian `uo:evaluasi-berbagi`.
  - Ambang bawaan: 4 perangkat, 3 latihan bersamaan, atau 5 ambil-alih dalam 7 hari. Tanda hilang setelah 7 hari di bawah ambang.
  - Mahasiswa menerima pesan ramah (banner beranda dan notifikasi, maksimal sekali per 7 hari). Peran khusus menerima pesan tegas dan admin diberi tahu.
  - Dasbor menampilkan angka agregat.
- **D:** label "Akun mahasiswa", "Akun aktif", dan "Akun".
- **E:**
  - 2FA aplikasi autentikator dengan kode pemulihan, wajib untuk pengguna panel. Bisa dimatikan hanya lewat `UO_MFA_REQUIRED=false` untuk CI.
  - `/pengaturan/kata-sandi`: butuh kata sandi saat ini, mencabut sesi lain lewat `AuthenticateSession` dan rotasi token ingat-saya.
  - Cek kata sandi bocor lewat HIBP k-anonymity, tetap diizinkan bila layanan tidak terjangkau.
  - Masuk, ganti kata sandi, dan 2FA tercatat di audit log.

Semua nilai ada di `config/simulator.php`. Catatan awal: berisi keputusan kebijakan tahap awal, satu perbaikan integritas data yang bisa langsung dikerjakan, ajakan ke afiliasi (§4.8), dan daftar opsi penegakan yang ditunda beserta pemicunya.

**Kebijakan tahap awal (keputusan produk, 7 Des 2026):** berbagi **akun mahasiswa** **ditoleransi dan tidak ditegakkan**. Di tahap ini, semakin banyak orang yang mencoba simulator, semakin baik penyebaran informasi dan pemahaman manfaat platform. Yang ingin dicegah bukan berbagi itu sendiri, melainkan (1) rusaknya data karena dua orang saling menimpa, dan (2) hilangnya kesempatan mengubah pemakai bersama menjadi akun terdaftar yang tercatat sebagai undangan.

**Prinsip:**
- **Toleransi bukan izin tertulis.** Syarat & Ketentuan tetap menyatakan satu orang satu akun. Platform tidak mempromosikan berbagi akun secara terbuka, supaya S&K tetap bisa ditegakkan ketika pemicunya terpenuhi.
- **Tidak ada penegakan terhadap akun mahasiswa pada tahap ini:** tidak ada batas perangkat login, tidak ada pembatasan fitur, dan tidak ada penalti. Akun yang terdeteksi dipakai bersama hanya menerima **pesan yang ramah dan informatif** (bagian B2), yang mengarahkan ke afiliasi.
- **Berbagi diarahkan menjadi pertumbuhan lewat afiliasi (§4.8):** pemakai bersama diajak membuat akun sendiri dengan kode undangan pemilik akun.
- **Pengecualian: akun kontributor, penyusun, dan admin tidak boleh dibagi** (Perjanjian Kontributor §4.5, poin §4.6, hak menerbitkan soal §4.3). Tidak ada toleransi untuk peran ini.
- **Privasi.** Sinyal jumlah perangkat hanya dipakai untuk metrik agregat. Tidak ada IP, geolokasi, atau sidik jari perangkat yang disimpan untuk keperluan ini. Sinyal berbagi akun hanya berupa angka (jumlah perangkat, tumpang tindih sesi) dan dijelaskan terbuka di halaman privasi. Pesan untuk akun yang ditandai ditulis tidak menuduh.

**A. Sesi aktif per perangkat (perbaikan integritas data, bisa langsung dikerjakan).**
Masalah saat ini: sesi latihan yang sedang berjalan disimpan satu baris per akun (`active_sessions`, kunci `user_id`) dengan `updateOrCreate` tanpa pengecekan perangkat. Dua orang yang memakai akun yang sama bersamaan diam-diam saling menimpa ujian yang berjalan.
- `active_sessions` berkunci `(user_id, device_id)`. `device_id` adalah string acak yang dibuat di browser (cookie first-party atau localStorage) dan dikirim ke API lewat header. Ini **bukan sidik jari**: tidak dibuat dari ciri perangkat dan hanya pengenal sesi belajar.
- Jumlah sesi aktif per akun dibatasi (nilai dikonfigurasi). Bila lewat, yang terlama dihapus.
- Beranda menampilkan **"Sesi yang belum selesai"**: MK, mode, progres, terakhir aktif, dan penanda "Perangkat ini" atau "Perangkat lain", dengan tombol *Lanjutkan* dan *Hapus*. Melanjutkan sesi dari perangkat lain memindahkan sesi ke perangkat ini, jadi perpindahan HP ke laptop tetap bisa.
- Migrasi: baris yang sudah ada diberi `device_id` khusus (`legacy`) dan tetap bisa dilanjutkan dari perangkat mana pun.
- `attempts` (hasil yang sudah selesai) tidak berubah.

**B. Ajakan "Belajar bersama?" yang mengarah ke afiliasi.**
- Komponen lembut yang bisa ditutup. **Tidak pernah tampil selama ujian berjalan.** Penempatan: halaman hasil, kartu kecil di beranda, dan halaman Undang teman (§4.8).
- Isi: ajakan agar teman membuat akun sendiri lewat kode undangan pemilik akun, dengan penekanan bahwa tiap orang punya progres, riwayat, dan remedial sendiri sehingga tidak tercampur. Tombol *Bagikan* (WhatsApp atau salin tautan `/r/KODE` milik pengguna) dan *Salin teks*.
- **Teks manfaat diambil dari konfigurasi** (`referral_benefit_copy`). Selama manfaat (K) belum aktif, teksnya netral dan tanpa janji, mis. "Teman yang mendaftar lewat tautanmu tercatat sebagai undanganmu. Manfaat untuk kalian berdua akan diumumkan." Setelah (K) aktif, teksnya menyebut manfaat dua sisi (trial untuk teman, imbalan untuk pengundang saat teman membeli) sesuai aturan (K).
- **Kondisi tampil:** untuk semua pengguna, dengan teks yang selalu generik. Frekuensi diatur di sisi browser (localStorage): setelah ditutup, tidak muncul lagi selama jeda yang dikonfigurasi. Akun yang ditandai berbagi mendapat pesan terpisah dan lebih spesifik (bagian B2).
- **Statistik efektivitas** (opsional): penghitung agregat per penempatan (tampil, klik bagikan, ditutup) tanpa identitas pengguna dan tanpa IP.

**B2. Pesan untuk akun yang ditandai berbagi (keputusan produk, 7 Des 2026).** Akun yang terdeteksi dipakai bersama menerima pesan yang jelas, ramah, dan tidak menuduh. Tujuannya informatif dan mengarahkan ke afiliasi, bukan penegakan. Pesan dikirim lewat sistem notifikasi (§4.10), jadi bagian ini bergantung pada (M).
- **Sinyal (hanya angka, presisi tinggi, dari `device_id` dan bukan IP).** Akun ditandai bila salah satu terpenuhi: (1) jumlah `device_id` berbeda yang aktif dalam 7 hari mencapai ambang, (2) latihan dari dua perangkat dengan waktu tumpang tindih mencapai ambang dalam 7 hari, atau (3) ambil-alih sesi antar perangkat mencapai ambang dalam 7 hari. Semua ambang dikonfigurasi. Evaluasi berjalan terjadwal (harian), bukan real time. Tanda dihapus otomatis bila sinyal turun di bawah ambang selama jeda yang dikonfigurasi.
- **Data:** `account_signals` — `user_id`, `type` (`shared_use`), `first_flagged_at`, `last_evaluated_at`, `cleared_at`, `counts` (JSON berisi angka saja: `devices_7d`, `overlaps_7d`, `takeovers_7d`), `message_shown_at`. Tidak ada IP, user agent, atau identitas perangkat di tabel ini.
- **Tampilan:** banner non-modal di beranda dan satu item di pusat notifikasi (tipe `akun_berbagi`). Tidak pernah tampil selama ujian berjalan. Bisa ditutup, dan selama masih ditandai muncul lagi paling sering sekali per jeda yang dikonfigurasi.
- **Isi (ramah, tidak menuduh):** akun ini tampaknya dipakai di beberapa perangkat atau oleh beberapa orang, dan itu tidak masalah untuk saat ini. Supaya progres, riwayat, dan remedial masing-masing tidak tercampur, ajak teman membuat akun sendiri lewat kode undanganmu, dengan tombol *Bagikan tautan undangan*. Bila (K) aktif, teks menyebut manfaat dua sisi. Opsional: satu kalimat pengingat bahwa S&K menyatakan satu akun untuk satu orang.
- **Tidak mengubah apa pun pada akun:** tidak ada pembatasan fitur, tidak ada penalti, dan pesan tidak memengaruhi status akun.
- **Akun kontributor, penyusun, dan admin yang ditandai** tidak mendapat pesan ramah di atas. Mereka mendapat pesan tegas bahwa akun peran ini tidak boleh dibagi, dan admin menerima notifikasi (§4.10) karena peran ini tidak ditoleransi.
- **Admin:** jumlah akun yang ditandai ditampilkan sebagai angka agregat di dasbor. Daftar per akun hanya-baca untuk admin bersifat opsional dan tanpa aksi penegakan.

**C. Anti-penyalahgunaan terkait ajakan** (arah untuk (K), bukan implementasi sekarang): ajakan mendorong lebih banyak akun, jadi manfaat tidak boleh bisa dipanen dengan akun tambahan milik satu orang. Karena itu trial hanya untuk email baru yang terverifikasi dan satu trial per email yang dinormalisasi (titik dan `+` pada alias Gmail diabaikan), imbalan pengundang hanya cair setelah pembayaran nyata dan setelah masa tunggu refund, kode milik diri sendiri ditolak (§4.8), dan ada batas imbalan per pengundang. Admin bisa membatalkan atribusi yang mencurigakan (§4.8).

**D. Metrik yang jujur.** Dasbor dan laporan admin memakai label **"akun aktif"**, bukan "mahasiswa aktif", karena yang dihitung adalah akun. Opsional: widget agregat "Perangkat per akun" (1, 2, 3 atau lebih), diperkirakan dari jumlah sesi login aktif per akun, hanya sebagai angka, tanpa daftar akun, agar ukuran berbagi akun diketahui sebelum memutuskan apa pun.

**E. Keamanan akun dasar (tidak terkait toleransi berbagi).**
- Autentikasi dua langkah wajib untuk admin dan penyusun (dukungan bawaan Filament, versi tepatnya dicek lebih dulu).
- Ganti password butuh password saat ini dan mencabut semua sesi login lain (bila fitur ganti password belum ada, ditambahkan).
- Pengecekan password yang sudah bocor saat daftar dan ganti password, dengan perilaku aman bila layanan pengecekan tidak terjangkau.
- Login baru, ganti password, dan pencabutan sesi tercatat di audit log.
- Pembatas laju login yang ada tetap berlaku. Peringatan "jangan pakai password UT" tetap ada di registrasi.

**F. Opsi penegakan yang ditunda, dengan pemicunya.**
- **Opsi:** batas jumlah perangkat login dan halaman "Perangkat saya", verifikasi perangkat baru lewat kode email (perangkat diingat sekitar 30 hari lewat cookie, butuh SMTP), notifikasi login dari perangkat baru, tindakan bertahap atas akun yang ditandai (peringatan, paksa login ulang dan ganti password, kunci sementara dengan jalur banding), dan paket kelompok berbayar untuk belajar bersama.
- **Pemicu meninjau ulang:** sistem langganan atau trial mulai aktif ((H) dan (K)), penyalahgunaan atau beban server yang nyata, atau pengguna mengeluhkan data yang tercampur.
- **Tidak akan dilakukan:** pemblokiran berdasarkan IP atau lokasi (jaringan seluler dan warnet membuatnya berisik), sidik jari perangkat, mewajibkan nomor telepon, NIM, atau KTP, dan penangguhan otomatis dari satu sinyal.

**Kriteria penerimaan:**
- Dua perangkat yang memakai akun yang sama bisa memulai simulasi bersamaan tanpa saling menimpa. Tiap sesi tersimpan terpisah.
- Beranda menampilkan sesi yang belum selesai dari semua perangkat dengan penanda "Perangkat ini" atau "Perangkat lain". Melanjutkan dari perangkat lain memindahkan sesi ke perangkat ini, dan sesi bisa dihapus.
- Batas jumlah sesi aktif per akun berlaku dan yang terlama dihapus.
- Sesi lama sebelum migrasi tetap bisa dilanjutkan.
- Ajakan umum tidak pernah tampil selama ujian berjalan, bisa ditutup, tidak muncul lagi selama jeda, dan teksnya tidak menyebut deteksi berbagi akun.
- Akun yang sinyalnya melewati ambang menerima pesan akun berbagi di beranda dan pusat notifikasi. Pesan tidak tampil saat ujian, bisa ditutup, dan tidak muncul lagi selama jeda.
- Sinyal dihitung dari `device_id`. `account_signals` tidak menyimpan IP, user agent, atau identitas perangkat. Tanda dihapus otomatis bila sinyal turun.
- Pesan akun berbagi ramah, tidak menuduh, memuat tombol bagikan tautan undangan, dan tidak mengubah atau membatasi apa pun pada akun.
- Akun kontributor, penyusun, atau admin yang ditandai memicu notifikasi ke admin dan mendapat pesan tegas, bukan pesan ramah.
- Uji otomatis mencakup tiap sinyal dan ambangnya, penghapusan tanda, pesan tidak tampil saat ujian, dan pesan khusus peran.
- Tombol bagikan membawa tautan `/r/KODE` milik pengguna. Teks manfaat diambil dari konfigurasi, dan tanpa konfigurasi tampil teks netral tanpa janji.
- Tidak ada IP, geolokasi, atau sidik jari yang disimpan untuk keperluan bagian ini.
- Dasbor dan laporan memakai label "akun aktif".
- Autentikasi dua langkah wajib untuk admin dan penyusun. Ganti password mencabut sesi lain. Kejadian keamanan tercatat di audit log.
- Tidak ada penegakan terhadap akun mahasiswa. Akun kontributor, penyusun, dan admin tidak mendapat toleransi.
- Uji otomatis mencakup sesi per perangkat, batas sesi, pemindahan sesi, migrasi baris lama, otorisasi per peran, dan kondisi ajakan (tidak tampil saat ujian).

**Pertanyaan terbuka (perlu diputuskan pemilik produk):**
- Batas jumlah sesi aktif per akun, dan jeda tampil ajakan setelah ditutup.
- Teks manfaat pada ajakan, yang bergantung pada keputusan (K).
- Apakah akun yang dipakai di banyak perangkat mendapat ajakan lebih sering.
- Apakah S&K ditambah kalimat bahwa pemilik akun bertanggung jawab atas pemakaian akunnya.
- Apakah widget "Perangkat per akun" ditampilkan di admin.
- Ambang tiap sinyal berbagi akun (jumlah perangkat, tumpang tindih, ambil-alih) dan lama tanda sebelum dihapus otomatis.
- Jeda tampil pesan akun berbagi, dan apakah pesan menyertakan pengingat S&K.
- Apakah admin boleh melihat daftar per akun yang ditandai, atau hanya angka agregat.

**Di luar scope bagian ini:** penegakan berbagi akun (bagian F), manfaat afiliasi itu sendiri (K), kartu berbagi skor di media sosial, dan pemisahan riwayat dari akun yang sudah dipakai bersama.

### 4.10 Sistem Notifikasi — spesifikasi (belum dibangun sebagai sistem umum)

**Status (7 Des 2026):** bagian dalam aplikasi **sudah dibangun** (PR feat/notifikasi). Layanan `App\Support\Notifier` menjadi satu pintu, dan katalog tipe ada di `config/notifikasi.php` (kategori, wajib atau opsional, templat, prioritas, masa tampil). Semua notifikasi lama dialihkan ke sana: keputusan kontributor, Tambah MK, dan bank soal tersedia. Notifikasi baru untuk penyusun: soal terbit, dikembalikan, atau ditarik, serta poin masuk atau dibatalkan. Tersedia lonceng di header dan simulator, halaman `/pemberitahuan` (baca, baca semua, hapus), `GET /api/pemberitahuan`, dan `/pengaturan/notifikasi`. *Manajemen → Pengumuman* punya segmen, jadwal, pratinjau penerima, statistik dibaca dan ditutup, serta audit log. Pembatasan yang berlaku: pembatas laju per kategori, penghapusan duplikat, kedaluwarsa, dan cron harian `uo:rapikan-notifikasi`. Simulator tidak mengambil pemberitahuan selama ujian. Email memakai templat yang sama dan disertai tautan berhenti berlangganan bertanda tangan untuk kategori opsional serta log pengiriman, tetapi baru aktif setelah SMTP produksi menyala. Keputusan bawaan yang dipakai sambil menunggu pemilik produk: kategori wajib adalah akun, keputusan atas permohonan, dan syarat; email opsional bawaannya mati; banner hanya untuk prioritas penting; notifikasi yang sudah dibaca disimpan 90 hari; hanya admin yang boleh membuat pengumuman. Semua nilai ini bisa diubah di konfigurasi.

**Catatan awal (sebelum dibangun):** Fondasi teknisnya sudah ada sebagian: tabel `notifications` (notifikasi database Laravel), kelas `NewContributorApplication` (notifikasi ke admin lewat Filament), kelas `UserNotice` (pemberitahuan umum ke pengguna), dan rute tandai-dibaca `/pemberitahuan/{id}/baca`. Yang belum ada: tampilan pusat notifikasi di luar halaman kontribusi, preferensi pengguna, pengumuman dari admin, email, dan satu pintu bagi semua fitur. Kebutuhan dari fitur lain sudah menumpuk, sehingga tanpa sistem umum tiap fitur akan membuat mekanismenya sendiri.

**Kebutuhan (sumber → penerima):**
- **Kontributor:** permohonan disetujui, ditolak, atau masuk daftar tunggu; undangan dari daftar tunggu; Perjanjian versi baru perlu disetujui (§4.5); soal terbit, ditarik, atau perlu revisi; poin masuk atau dibatalkan (§4.6); versi ekstensi ditarik.
- **Mahasiswa:** bank soal untuk MK yang diminta sudah tersedia (§4.5, penutup siklus); pengumuman platform; perubahan S&K.
- **Afiliasi:** teman mendaftar lewat kode (§4.8), dan kelak trial atau imbalan (K).
- **Akun berbagi:** pesan akun berbagi (§4.9 B2) dan ajakan "Belajar bersama?".
- **Admin:** permohonan kontributor baru, soal perlu ditinjau, permintaan tambahan cakupan, akun kontributor atau admin yang ditandai berbagi, tanda kecurigaan afiliasi.
- **Keamanan (setelah SMTP):** login dari perangkat baru, ganti password.

**Prinsip:**
- **Satu sistem, banyak sumber.** Semua fitur memanggil satu layanan (`Notifier`). Tidak ada mekanisme notifikasi baru di luar sistem ini.
- **Kategori wajib dan opsional.** Kategori **wajib** (keamanan, perubahan syarat, keputusan atas permohonan pengguna sendiri, peran tidak boleh dibagi) tidak bisa dimatikan. Kategori **opsional** (pengumuman, ajakan afiliasi, bank soal tersedia, pesan akun berbagi untuk mahasiswa) bisa dimatikan per kategori. Pesan bernuansa promosi lewat email memerlukan persetujuan (opt-in, bawaan mati).
- **Saluran:** (1) dalam aplikasi: lonceng, halaman `/pemberitahuan`, dan banner; (2) email, menunggu SMTP produksi. WhatsApp, SMS, dan notifikasi push browser tidak dibangun.
- **Tidak mengganggu ujian.** Tidak ada banner atau modal selama ujian berjalan. Pesan antre sampai ujian selesai.
- **Privasi.** Isi notifikasi tidak memuat data sensitif, teks soal, atau teks modul. Email tidak memakai pelacak (tanpa pixel pelacak).
- **Anti-spam.** Pembatas laju per pengguna per kategori, penghapusan duplikat, jeda tampil, dan masa kedaluwarsa (`expires_at`).
- **Teks manfaat dari konfigurasi.** Tidak ada janji manfaat yang ditanam di kode (§4.8, (K)).

**Komponen:**
1. **Layanan `Notifier`** sebagai satu pintu: menerima penerima (pengguna, peran, atau segmen), tipe, muatan, dan saluran opsional.
2. **Katalog tipe notifikasi** (konfigurasi): kode, kategori (wajib atau opsional), saluran bawaan, templat teks Indonesia, prioritas (info atau penting), masa tampil, bisa ditutup atau tidak, dan boleh ditunda saat ujian atau tidak.
3. **Pusat notifikasi pengguna:** ikon lonceng di header dengan jumlah belum dibaca, halaman `/pemberitahuan` (daftar, tandai dibaca, tandai semua dibaca, hapus), dan banner untuk prioritas penting (satu per waktu, bila ditutup tersembunyi selama jeda). Termasuk di dalam simulator lewat `GET /api/pemberitahuan` (jumlah belum dibaca dan daftar ringkas).
4. **Preferensi:** halaman `/pengaturan/notifikasi` untuk menghidupkan atau mematikan kategori opsional dan email per kategori.
5. **Pengumuman admin (broadcast):** *Manajemen → Pengumuman* berisi judul, isi singkat, tautan, segmen (semua, per peran, per program studi, per MK yang diambil, kontributor), jadwal tayang dan kedaluwarsa, prioritas, pratinjau jumlah penerima, dan statistik dibaca atau ditutup. Hanya admin yang bisa membuat, dan tercatat di audit log. Pengumuman disajikan lewat kueri sesuai segmen tanpa menggandakan satu baris per pengguna.
6. **Notifikasi admin:** melanjutkan notifikasi database Filament dan badge menu yang sudah ada, digabung ke katalog tipe yang sama.
7. **Email (setelah SMTP):** antre, memakai templat yang sama dengan dalam aplikasi, ada tautan berhenti berlangganan untuk kategori opsional, dan log pengiriman (status, tanpa isi sensitif). Kategori wajib tetap terkirim.

**Data (tambahan skema `apps/web`):**
- `notifications` bawaan Laravel tetap dipakai untuk notifikasi personal, dengan tambahan `type_code` dan `expires_at` bila belum ada.
- `notification_preferences` — `user_id`, `category`, `in_app`, `email`.
- `announcements` — `title`, `body`, `url`, `segment` (JSON), `priority`, `starts_at`, `ends_at`, `created_by`, timestamp.
- `announcement_reads` — `user_id`, `announcement_id`, `read_at`, `dismissed_at`.
- `notification_deliveries` — `notification_id`, `channel`, `status`, `sent_at`, `error` (hanya untuk email).

**Kriteria penerimaan:**
- Semua fitur yang butuh notifikasi (kontributor, poin, afiliasi, bank soal tersedia, akun berbagi) memakai `Notifier`, dan tidak ada mekanisme notifikasi terpisah yang baru.
- Lonceng menampilkan jumlah belum dibaca. Halaman `/pemberitahuan` bisa menandai dibaca, menandai semua dibaca, dan menghapus.
- Banner dan modal tidak tampil selama ujian berjalan, dan pesan antre sampai selesai.
- Kategori wajib tidak bisa dimatikan. Kategori opsional bisa dimatikan dan preferensinya dihormati.
- Admin bisa membuat pengumuman dengan segmen dan jadwal, melihat pratinjau jumlah penerima, dan melihat statistik dibaca. Segmen diterapkan dengan benar dan tercatat di audit log. Hanya admin yang bisa membuat.
- Pembatas laju, penghapusan duplikat, dan kedaluwarsa bekerja.
- Email (setelah SMTP): templat, antrean, tautan berhenti berlangganan untuk kategori opsional, dan log pengiriman. Kategori wajib tetap terkirim, dan tidak ada pelacak.
- Isi notifikasi tidak memuat data sensitif, teks soal, atau teks modul.
- Notifikasi admin mencakup permohonan kontributor baru dan akun peran khusus yang ditandai berbagi.
- Uji otomatis mencakup otorisasi, segmen, preferensi, kedaluwarsa, dan antrean saat ujian.

**Pertanyaan terbuka (perlu diputuskan pemilik produk):**
- Kategori mana saja yang wajib.
- Apakah email opt-in bawaannya mati untuk semua kategori opsional.
- Berapa lama notifikasi disimpan sebelum dihapus otomatis.
- Siapa selain admin yang boleh membuat pengumuman, bila ada.
- Apakah banner di dalam aplikasi untuk kategori opsional bawaannya hidup.

**Di luar scope bagian ini:** WhatsApp, SMS, notifikasi push browser, notifikasi di ekstensi, percakapan atau obrolan, dan uji A/B pesan.

### 4.11 Prinsip Desain, Bahasa, dan Pengalaman Pengguna — kaidah lintas komponen

**Status:** berlaku untuk semua komponen (simulator, situs, panel admin, ekstensi) dan semua fitur baru. Pekerjaan audit atas UI yang sudah ada tercatat di roadmap (N).

**Prinsip dasar:** semakin mudah produk dipakai, semakin baik pengalamannya. Pengguna kita mahasiswa UT, banyak yang bekerja atau belajar paruh waktu, memakai HP kelas menengah dengan jaringan seluler yang tidak selalu stabil. Mereka tidak seharusnya belajar istilah kita. Istilah, warna, dan simbol harus bisa dipahami pada pandangan pertama tanpa penjelasan.

**A. Bahasa dan istilah**
1. **Bahasa sehari-hari.** Pakai kata yang umum dipakai pengguna. Hindari istilah internal dan jargon teknis atau ekonomi (mis. cakupan, pasokan, atribusi, ledger, payload, enrolment).
2. **Sebut siapa dan apa.** Nama menu dan judul halaman menyebut siapa yang melakukan apa ("Permintaan Tambah MK"), bukan konsep abstrak. Tombol berupa kata kerja yang menyebut hasilnya ("Mulai simulasi", "Ajukan tinjauan"), bukan "Submit" atau "Proses".
3. **Satu konsep, satu istilah** di seluruh produk. Jangan bergantian memakai sinonim (permintaan, permohonan, pengajuan) untuk hal yang berbeda atau sama.
4. **Pertahankan istilah UT yang sudah dikenal** (MK, BMP, modul, KB, semester, UAS, remedial). Jelaskan singkatan saat pertama muncul di halaman.
5. **Pesan galat** menjelaskan apa yang terjadi dan apa yang bisa dilakukan berikutnya, tanpa kode teknis. Detail teknis dicatat di log, bukan ditampilkan.
6. **Penjelas satu kalimat** di bawah judul halaman, terutama di panel admin. Keadaan kosong menjelaskan langkah berikutnya, bukan hanya "Tidak ada data".
7. **Angka dan satuan jelas.** "38 dari 50 soal", bukan hanya "76%". Tanggal berformat Indonesia (mis. 7 Des 2026), waktu dengan zona yang diberi label.
8. **Sapaan dan register formal.** Pengguna kita akademisi, jadi seluruh UI memakai sapaan **"Anda"** dan bahasa Indonesia baku yang sopan: tanpa "kamu", "lo", "gue", bahasa gaul, singkatan chat, emoji, atau seruan berlebihan. Formal tidak berarti kaku atau bertele-tele: kalimat tetap pendek, ramah, dan langsung ke inti. Formal juga tidak berarti jargon, jadi prinsip 1 tetap berlaku. Contoh: "Anda belum menyelesaikan simulasi ini. Lanjutkan?", bukan "Yuk lanjut, kamu belum selesai!". Berlaku untuk simulator, situs, panel admin, ekstensi, email, dan pemberitahuan. Ajakan "Belajar bersama?" (§4.9 B) memakai nada undangan yang sopan.
9. **Istilah baru wajib masuk glosarium di bawah sebelum dipakai di UI.** Pull request yang menambah istilah ikut memperbarui glosarium.

**B. Warna dan simbol**
1. **Warna punya arti tetap dan konsisten:** hijau = benar, aman, atau berhasil; merah = salah, bahaya, atau kritis; kuning atau oranye dengan ikon ⚠ = waspada atau perlu perhatian; biru = informasi netral dan navigasi; abu-abu = nonaktif atau belum. **Tombol kuning penuh = aksi utama** (keputusan pemilik 9 Des 2026): kuning sebagai tombol tidak berarti waspada, karena penanda waspada selalu disertai ikon ⚠ dan teks. Arti ini tidak boleh dipakai untuk hal lain.
2. **Warna kategori tidak boleh memakai warna makna.** Penanda jenis soal, status, atau kategori memakai warna yang tidak bertabrakan dengan hijau dan merah makna, dan selalu disertai ikon atau teks. *Temuan awal:* di beranda produksi, jenis soal "Benar / Salah" berwarna merah muda dan "Sebab-akibat" oranye, yang bisa terbaca sebagai kesalahan atau peringatan.
3. **Warna tidak pernah menjadi satu-satunya penanda.** Selalu ada teks atau ikon pendamping. Kontras teks minimal 4,5:1 dan komponen antarmuka minimal 3:1, di mode terang maupun gelap.
4. **Simbol yang dikenal umum, dengan label.** Gunakan simbol yang maknanya universal (✓ berhasil, ✕ tutup atau hapus, ⚠ peringatan, ⓘ informasi, ikon lonceng untuk pemberitahuan, ikon cari, ↻ muat ulang), dan sertakan label teks. Ikon tanpa label hanya untuk simbol yang benar-benar universal. Satu set ikon dengan satu gaya.
5. **Tombol.** Satu aksi utama per layar (kuning penuh dengan teks gelap, keputusan pemilik 9 Des 2026), aksi sekunder berupa garis tepi, aksi merusak berwarna merah dengan konfirmasi. Urutan tombol konsisten. Target sentuh minimal 44 px di HP (batas bawah WCAG 2.2 adalah 24 px).
6. **Hierarki dan tata letak.** Satu tugas utama per layar, judul yang jelas, ruang kosong yang cukup, teks dasar minimal 16 px di HP. Simulator dirancang HP lebih dulu (sudah ada preseden: bar navigasi soal yang menutupi pilihan jawaban di HP sudah diperbaiki).
7. **Umpan balik atas setiap aksi.** Ada keadaan memuat, berhasil, dan gagal dengan bahasa yang jelas. Tidak boleh ada layar kosong atau macet tanpa penjelasan (preseden: "Memuat bank soal…" yang macet di HP sudah diperbaiki).
8. **Gerak hormat pada `prefers-reduced-motion`** (sudah berlaku di simulator).
9. **Satu sistem desain.** Simulator, situs, admin, dan ekstensi memakai token yang sama (warna makna, tipografi, ikon, istilah), disimpan di satu tempat dan bukan disalin per komponen.
10. **Aksesibilitas:** WCAG 2.2 AA sebagai acuan semua UI (selaras §4.7), fokus keyboard terlihat, label pada semua isian, `lang="id"`, dan teks alternatif untuk gambar bermakna.

**C. Pengujian keterpahaman**
- Setiap fitur baru yang menghadap pengguna diuji dengan sekitar lima orang yang belum pernah melihatnya, dengan tugas konkret tanpa bantuan (mis. mulai simulasi sebuah MK, lihat hasil, daftar jadi kontributor, temukan panduan ekstensi).
- Diuji di HP kelas menengah dengan jaringan lambat, bukan hanya di laptop pengembang.
- Setiap PR yang mengubah UI menyertakan daftar periksa: istilah ada di glosarium, warna sesuai arti, tidak ada informasi yang hanya lewat warna, target sentuh dan kontras terpenuhi.

**D. Glosarium istilah baku** (istilah lama yang masih muncul di UI atau di bagian PRD lain dibaca sebagai istilah baru, dan disesuaikan lewat roadmap (N)):

| Istilah baku | Artinya | Jangan dipakai |
|---|---|---|
| MK | Mata kuliah | course, matkul |
| Bank soal | Kumpulan soal satu MK | dataset, paket soal |
| Simulasi | Satu kali mengerjakan soal, dalam mode Ujian, Belajar, atau Evaluasi | attempt, sesi (untuk hasil) |
| Soal terbit | Soal yang sudah ditinjau dan muncul di simulator | published |
| Kontributor | Mahasiswa yang menyusun soal (peran teknis `penyusun` tampil sebagai "Kontributor") | penyusun, author |
| Permohonan Kontributor | Pendaftaran untuk menjadi kontributor | aplikasi kontributor |
| **MK yang boleh saya susun** | MK yang boleh diajukan soalnya oleh kontributor | cakupan, scope |
| **Permintaan Tambah MK** | Kontributor meminta izin menyusun soal untuk MK lain | Permintaan Cakupan |
| **Permintaan Mahasiswa (MK Baru)** | Mahasiswa meminta bank soal untuk MK atau program studi yang belum ada | Permintaan Bank Soal |
| **Kebutuhan vs Ketersediaan Soal** | Perbandingan jumlah peminta dan soal yang tersedia per MK | Permintaan vs Pasokan |
| Daftar tunggu | Pemohon yang layak tetapi belum dibutuhkan saat ini | waitlist |
| Poin kontribusi; saldo **tersedia** dan **tertunda** | Tertunda = menunggu masa tunggu sebelum bisa dipakai | ledger, vesting |
| Kode undangan, Undang teman | Fitur mengundang orang lain | afiliasi, referral (di UI) |
| Pemberitahuan | Pesan di dalam aplikasi | notifikasi (di UI) |
| Pengumuman | Pesan dari admin ke banyak pengguna | broadcast |
| Akun aktif | Akun yang mengerjakan minimal satu simulasi | mahasiswa aktif |
| **Batas minimum** | Nilai minimum UT (30%) | ambang |
| MK yang saya ambil | MK yang dipilih pengguna untuk disimulasikan | enrolment |
| Ulangi soal yang salah | Mode remedial (kata "remedial" boleh disertakan sebagai keterangan) | remedial berbasis histori |
| Ragu-ragu | Penanda soal yang ingin ditinjau lagi sebelum dikumpulkan | tandai, flag, ditandai |
| Riwayat Perubahan | Catatan siapa mengubah apa dan kapan (boleh ditulis "Audit Log" di panel admin) | audit trail |
| Ekstensi Chrome | UT Modul Loader | add-on, plugin |
| Perjanjian Kontributor, Syarat & Ketentuan | Dokumen yang disetujui pengguna | ToS, agreement |

**E. Temuan audit awal (masuk roadmap (N)):**
- Menu admin "Permintaan Cakupan", "Permintaan vs Pasokan", dan "Permintaan Bank Soal" sulit dibedakan dan memakai istilah yang tidak umum. Usulan: ganti sesuai glosarium dan pecah grup "Manajemen" per alur kerja: **Kontributor** (Permohonan Kontributor, Permintaan Tambah MK, Poin Kontributor, Aturan Poin, Rilis Ekstensi), **Kebutuhan konten** (Permintaan Mahasiswa (MK Baru), Kebutuhan vs Ketersediaan Soal), dan **Manajemen** (Pengguna, Riwayat Sesi, Laporan, Riwayat Perubahan).
- Kata "ambang" pada dasbor dan pengaturan MK diganti "batas minimum".
- Warna penanda jenis soal bertabrakan dengan warna makna (bagian B2).
- Ekstensi: tab Diagnostik berorientasi pengembang, dan penanda status (titik warna, ✓, !) belum disertai teks (selaras §4.7).
- Tiap halaman admin diberi penjelas satu kalimat di bawah judul.

**Kriteria penerimaan (untuk pekerjaan audit):**
- Semua teks UI memakai sapaan "Anda" dan register formal (tanpa "kamu", gaul, atau emoji).
- Semua teks UI yang menghadap pengguna memakai istilah di glosarium. Istilah lama pada kolom "Jangan dipakai" tidak muncul.
- Warna penanda kategori tidak memakai warna makna dan selalu disertai ikon atau teks.
- Tidak ada informasi yang hanya disampaikan lewat warna. Kontras memenuhi AA di mode terang dan gelap.
- Menu admin dikelompokkan per alur kerja dan setiap halaman punya penjelas satu kalimat.
- Daftar periksa UX ada di templat pull request.
- Uji keterpahaman dengan sekitar lima orang atas tugas utama (mulai simulasi, lihat hasil, daftar jadi kontributor, temukan panduan ekstensi) dilakukan, dengan mayoritas menyelesaikannya tanpa bantuan.

**Keputusan:** sapaan formal "Anda" (lihat A8).

**Pertanyaan terbuka (perlu diputuskan pemilik produk):**
- Nama final menu dan istilah di glosarium di atas (usulan, bisa diubah).
- Pustaka ikon yang dipakai sebagai satu set (usulan: Lucide, lihat §4.13 A9).
- Siapa yang memutuskan istilah baru (disarankan pemilik produk).

**Di luar scope bagian ini:** antarmuka bahasa Inggris, perombakan visual besar, dan sistem desain terpisah di luar token yang sudah ada.

### 4.12 Psikologi Kenyamanan dalam Desain — dari riset ke aturan

**Status:** spesifikasi, belum dikerjakan. Melengkapi §4.11 (bahasa, warna, simbol) dengan dasar psikologis dan aturan terapan. Pekerjaan penerapannya tercatat di roadmap (O).

**Tujuan:** mahasiswa merasa tenang, terkendali, dan percaya diri saat memakai UO Simulator, terutama pada saat yang paling menekan: sebelum mulai, di tengah waktu terbatas, ketika ada gangguan teknis, dan saat melihat hasil. Pengguna kita bukan hanya "pengguna mudah", mereka sedang menyiapkan ujian. Kecemasan ujian adalah kondisi nyata, jadi desain harus mengurangi tekanan yang tidak perlu dan tidak menambahnya.

**Kejujuran bukti.** Aturan di bawah dipilih dari riset yang kuat bila ada, dan ditandai bila bukti lemah atau bercampur. Dua hal yang perlu diwaspadai: (1) klaim populer "biru menenangkan, merah membuat marah" tidak didukung bukti yang konsisten, jadi tidak dijadikan dasar keputusan; (2) beberapa temuan tentang kecemasan ujian daring berasal dari survei kecil (satu studi 2025 memakai 65 mahasiswa dan 9 pengajar), jadi dipakai sebagai arah, lalu diuji pada pengguna kita sendiri (bagian D).

**A. Prinsip dan aturan terapannya**

| # | Prinsip psikologis | Aturan untuk UO |
|---|---|---|
| 1 | **Beban kognitif.** Memori kerja terbatas. Semakin banyak pilihan dan informasi, semakin lambat dan semakin melelahkan keputusan (hukum Hick, hukum Miller, teori beban kognitif). | Satu tugas utama per layar. Kelompokkan informasi menjadi potongan kecil, jangan menampilkan puluhan pilihan sekaligus. Sembunyikan hal yang jarang dipakai di balik "Lainnya" (pengungkapan bertahap). Hapus informasi yang tidak membantu keputusan saat itu. Kata "7 ± 2" bukan batas tegas, anggap sebagai pengingat untuk mengelompokkan. |
| 2 | **Batas waktu respons** (penelitian Nielsen, berbasis persepsi manusia): sekitar 0,1 detik terasa seketika, sekitar 1 detik menjaga alur berpikir, sekitar 10 detik batas perhatian. | Pilih jawaban, pindah soal, dan buka menu merespons nyaris seketika (target di bawah 0,1 detik secara visual). Perpindahan halaman target di bawah 1 detik. Di atas 1 detik tampilkan indikator memuat. Di atas 10 detik tampilkan kemajuan (persen atau tahap), kata yang jelas, dan jalan keluar (Coba lagi, Batalkan). Ukur di HP kelas menengah dengan jaringan lambat (bagian C). |
| 3 | **Visibilitas status dan kendali pengguna** (heuristik Nielsen 1, 3, 5): orang tenang bila tahu apa yang sedang terjadi dan bisa membatalkan. | Selalu tampilkan: jawaban tersimpan, sedang tersambung atau terputus, dan posisi soal. Tidak ada aksi berdampak tanpa umpan balik. Kirim jawaban memakai konfirmasi dengan ringkasan (jumlah terjawab, kosong, ragu-ragu) dan bisa dibatalkan sebelum final. Tombol berbahaya (Hapus, Akhiri) jauh dari tombol utama dan perlu konfirmasi. |
| 4 | **Rasa aman datang dari keakraban.** Ketidakpastian tentang platform adalah sumber stres, dan latihan sebelum ujian mengurangi kecemasan (survei: lebih dari 90% mahasiswa menilai latihan di platform membantu; studi Open University melaporkan sesi persiapan mengurangi ketidakpastian). | Sediakan jalur "Coba dulu" yang tidak tercatat dan tanpa konsekuensi untuk mengenal tampilan simulasi sebelum mengerjakan MK pertama. Ikuti konvensi yang sudah dikenal (hukum Jakob): pola navigasi, letak tombol, ikon umum. Jangan mengubah letak tombol utama antar mode tanpa alasan. |
| 5 | **Tekanan waktu dan kendali atas penunjuk waktu.** Bukti bercampur: sebagian mahasiswa merasa pewaktu membantu mengatur waktu, sebagian merasa terganggu atau tegang. Saran yang berulang di riset dan di LMS besar: beri pilihan menampilkan atau menyembunyikan. | Mode Ujian menampilkan sisa waktu secara default (membantu mengatur waktu), dengan satu tombol jelas untuk menyembunyikannya. Saat disembunyikan, ikon kecil tetap ada dan sisa waktu bisa dilihat sewaktu-waktu. Pilihan diingat per pengguna. Peringatan waktu (mis. 10 menit dan 1 menit tersisa) berupa teks tenang dan bisa diatur, tanpa bunyi, tanpa kedip, tanpa merah menyala. Mode Belajar dan Evaluasi boleh tanpa pewaktu. Pewaktu tidak memakai merah kecuali waktu hampir habis, dan selalu disertai angka. |
| 6 | **Rasa terkendali pada navigasi.** Navigasi kaku dan tidak bisa mundur dilaporkan sebagai pemicu stres, begitu pula kesulitan melacak kemajuan. | Bebas maju-mundur antar soal. Ikhtisar soal menunjukkan terjawab, kosong, dan "ragu-ragu" (dengan ikon dan teks, bukan hanya warna). Penanda "ragu-ragu" untuk kembali nanti. Hindari menggulir semua soal dalam satu halaman panjang. Soal dikelompokkan per topik atau KB bila relevan (di satu survei, 78,5% mahasiswa lebih suka pengelompokan per topik). |
| 7 | **Rasa aman data dan tidak kehilangan kemajuan.** Gangguan teknis adalah stresor yang paling sering dilaporkan (sekitar 91% mahasiswa pernah mengalaminya di studi yang sama). | Simpan otomatis setiap jawaban, termasuk saat jaringan putus (antrean lokal dan sinkron ulang). Tampilkan "Tersimpan" dan indikator koneksi. Setelah gangguan, lanjutkan tepat di tempat terakhir, dengan pesan yang menenangkan ("Jawaban Anda aman. Anda dapat melanjutkan"). Kalimat galat tidak menyalahkan pengguna. |
| 8 | **Umpan balik membentuk keyakinan diri (self-efficacy).** Umpan balik yang menjelaskan alasan lebih membantu daripada sekadar benar atau salah. Dalam eksperimen, umpan balik negatif palsu menurunkan keyakinan diri dan memori. Umpan balik yang menyoroti tugas, bukan diri, lebih aman secara motivasi. | Bahasa yang fokus pada soal, bukan pada orang: "Jawaban yang tepat adalah B, karena …", bukan "Anda salah". Selalu sertakan penjelasan dan langkah berikutnya ("Ulangi soal yang salah"). Tampilkan kemajuan dan kekuatan ("Anda menjawab benar 32 dari 50 soal, naik dari 27 pada percobaan lalu") sebelum kekurangan. Hasil di bawah batas minimum dibahasakan sebagai bahan belajar dengan rencana berikutnya, tanpa kata yang menghakimi dan tanpa merah yang berlebihan. |
| 9 | **Aturan puncak-akhir (peak-end).** Orang menilai pengalaman terutama dari momen paling intens dan dari bagaimana pengalaman itu berakhir. Momen bingung dan frustrasi ikut menjadi "puncak" yang diingat. | Rancang dengan sengaja momen puncak: soal pertama, gangguan teknis, dan kirim jawaban. Rancang akhir dengan sengaja: halaman hasil yang jelas, ringkas, dan menenangkan, satu langkah berikut yang menonjol, dan ucapan sopan. Jangan mengakhiri sesi dengan layar galat, iklan, atau pesan akun. Perbaiki momen negatif terbesar lebih dulu daripada memoles hal kecil. |
| 10 | **Estetika dan kegunaan.** Tampilan rapi membuat produk terasa lebih mudah dipakai dan lebih bisa dimaafkan, tetapi efeknya pada kesan pertama dan tidak menggantikan kegunaan nyata. | Tampilan bersih, ruang kosong cukup, tipografi konsisten. Jangan menutupi masalah kegunaan dengan hiasan. Hiasan tidak boleh menambah beban baca atau mengalihkan perhatian selama ujian. |
| 11 | **Warna: fungsi dan konsistensi, bukan klaim emosi.** Riset warna menunjukkan efek yang bergantung konteks, budaya, dan kombinasi, dan klaim universal sering tidak berdasar. Yang kokoh adalah konvensi fungsi (hijau berhasil, merah bahaya) dan kontras. | Pilih warna karena fungsinya (aturan §4.11 B), bukan karena "warna ini menenangkan". Nada visual keseluruhan tenang: latar netral, aksen terbatas, saturasi sedang, hindari merah dan oranye besar untuk keadaan biasa. Alarm hanya untuk keadaan yang benar-benar perlu. Uji dengan pengguna nyata di mode terang dan gelap. |
| 12 | **Kenyamanan membaca.** Simulator adalah aktivitas membaca panjang di layar kecil. Survei yang sama menemukan 47,7% mahasiswa lebih suka antarmuka minimalis dan 30,7% lebih suka yang kaya fitur, jadi preferensi beragam. | Teks dasar minimal 16 px di HP, jarak antar baris longgar, panjang baris wajar. Tema terang dan gelap. Pilihan ukuran huruf (tiga tingkat). Soal yang panjang atau bergambar tidak terpotong dan mudah dibaca ulang. Kerapatan tampilan tetap satu pilihan baku, bukan pilihan yang membebani. |
| 13 | **Kendali motorik dan akses.** Tombol kecil dan rapat menyebabkan salah ketuk, terutama saat bergerak atau tegang. WCAG 2.2 mensyaratkan minimum 24 × 24 piksel (AA) dan menyarankan 44 × 44 bila memungkinkan. | Target sentuh utama minimal 44 × 44 px, dengan jarak yang cukup antar pilihan jawaban. Tidak ada aksi yang hanya bisa lewat geser atau tekan lama. Navigasi keyboard dan pembaca layar didukung (selaras §4.7 dan §4.11). |
| 14 | **Privasi dan rasa dihargai.** Pengawasan (kamera, pelacakan ketat) meningkatkan kecemasan secara nyata pada banyak mahasiswa. | UO tidak memakai kamera, pelacakan mata, atau penguncian peramban. Jelaskan secara singkat data apa yang disimpan dan mengapa (selaras §4.9 dan §5). Pesan keamanan akun ramah dan tidak menuduh. |

**A2. Setiap elemen membawa pesan psikologis (bahasa isyarat visual)**

Selain mengurangi tekanan (bagian A), desain juga **menyampaikan pesan** tanpa kata. Tiap elemen di layar dirancang dengan sengaja agar pesannya benar, konsisten, dan jujur. Contoh patokan yang menjadi acuan seluruh produk: *penunjuk waktu memberi tahu "ada batas waktu", bilah kemajuan memberi tahu "seberapa jauh lagi sampai selesai", dan warna bilah waktu memberi tahu "aman" (hijau) atau "hampir habis" (merah)*.

| Elemen | Pesan yang harus sampai | Aturan |
|---|---|---|
| **Penunjuk waktu** | "Ada batas waktu, atur kecepatan Anda." | Selalu dibaca bersama sisa waktu sebagai angka (mis. 24:10). Tidak memberi tekanan lebih dari kenyataan (lihat aturan kejujuran di bawah). |
| **Bilah sisa waktu** | "Waktu masih aman" sampai "waktu hampir habis". | Bilah menyusut mengikuti sisa waktu. Hijau saat sisa waktu masih longgar, kuning saat perlu mulai memperhatikan, merah hanya saat benar-benar hampir habis. Usulan batas awal (disesuaikan setelah uji): hijau di atas 50%, kuning 50% sampai 20%, merah di bawah 20%. Selalu ada angka dan teks, jadi warna bukan satu-satunya penanda (selaras §4.11 B3). Perubahan warna halus dan tidak berkedip. |
| **Bilah kemajuan soal** | "Saya sudah sampai mana, berapa lagi." | Bilah mengisi bertambah, bertuliskan "Soal 12 dari 50". Memakai warna netral atau biru (aksi dan informasi), **bukan** hijau-kuning-merah, agar tidak tertukar dengan bilah waktu. Kedua bilah dibedakan bentuk, letak, dan label. Menampilkan "sebentar lagi selesai" memberi dorongan menyelesaikan. |
| **Warna hijau dan merah** | Hijau: aman, benar, berhasil. Merah: salah, bahaya, kritis. | Arti tetap di seluruh produk (§4.11 B1). Merah dihemat untuk hal yang memang kritis, supaya ketika muncul benar-benar diperhatikan. |
| **Gerak dan animasi** | "Sistem sedang bekerja" atau "ini penting". | Gerak halus dan singkat. Tidak ada kedip, getar, atau gerak yang menarik perhatian selama mengerjakan soal. Patuh pada `prefers-reduced-motion`. |
| **Bunyi** | Tidak ada, secara default. | Tidak ada bunyi pada mode Ujian. Peringatan hanya visual dan teks. |
| **Ukuran dan posisi** | "Ini yang terpenting" atau "ini bisa diabaikan sekarang". | Tombol utama paling menonjol, informasi kedua mengecil. Soal dan jawaban paling besar, kontrol pendukung lebih kecil dan diam di tepi. Letak elemen yang sama tidak berpindah. |
| **Ruang kosong** | "Tenang, tidak terburu-buru." | Ruang cukup di sekitar soal dan pilihan jawaban, tidak penuh sesak. |
| **Teks dan nada** | "Kami mendukung Anda." | Sapaan "Anda", kalimat pendek, fokus pada langkah berikutnya (§4.11 A8, §4.12 A8). |

**Aturan kejujuran (tidak memanipulasi).** Pesan psikologis dipakai untuk membantu, bukan menekan atau membujuk dengan cara yang menyesatkan. Tidak ada urgensi palsu (mis. hitung mundur yang tidak benar-benar ada, "tinggal sedikit lagi!" yang tidak berdasar), tidak ada rasa bersalah yang disengaja, dan tidak ada pola desain yang mengelabui (dark pattern). Pewaktu dan warna waktu hanya muncul bila memang ada batas waktu. Mode Belajar tidak menampilkan tekanan waktu.

**B. Peta titik tekanan dan tanggapan desain**

| Momen | Perasaan yang sering muncul | Tanggapan desain |
|---|---|---|
| Pertama kali datang | Ragu: "Apakah ini untuk saya? Apakah resmi?" | Beranda menyebut jelas untuk siapa (mahasiswa UT), apa yang didapat, dan jalur "Coba dulu". Tampil jelas bahwa ini simulator belajar, bukan afiliasi resmi (selaras bagian disclaimer). |
| Memilih MK | Kewalahan oleh daftar | MK terkelompok (program studi, semester), pencarian, "MK yang saya ambil" di atas. |
| Sebelum mulai simulasi | Cemas: "Seperti apa nanti?" | Ringkasan jelas (jumlah soal, durasi, aturan), tombol utama "Mulai simulasi", jalur latihan. Tidak ada kejutan di tengah. |
| Di tengah simulasi | Tertekan waktu, ragu | Penunjuk waktu dengan kendali (A5), ikhtisar dan penanda ragu (A6), simpan otomatis (A7). |
| Gangguan teknis | Panik: "Jawaban saya hilang?" | Pesan tenang dan tegas bahwa jawaban aman, lanjutkan di tempat terakhir (A7). |
| Mengirim jawaban | Takut salah menekan | Konfirmasi dengan ringkasan, bisa dibatalkan sebelum final (A3). |
| Melihat hasil | Malu, kecewa, atau lega | Hasil yang suportif, penjelasan, dan langkah berikutnya (A8, A9). |
| Kembali lagi | Malas memulai ulang | Lanjutkan sesi yang belum selesai, "MK yang saya ambil", dan ringkasan kemajuan dari kali terakhir. |

**C. Anggaran kinerja (target, diverifikasi dengan pengukuran)**
- Umpan balik visual atas ketukan: di bawah 0,1 detik.
- Pindah soal dan buka halaman utama: di bawah 1 detik pada koneksi seluler menengah.
- Apa pun yang lebih dari 1 detik menampilkan indikator, dan lebih dari 10 detik menampilkan kemajuan dan jalan keluar.
- Tidak ada layar kosong tanpa penjelasan.
- Pengukuran dilakukan di HP kelas menengah dengan jaringan yang dibatasi, bukan di laptop pengembang.

**D. Mengukur kenyamanan, bukan menebak**
- **Pertanyaan satu butir setelah simulasi:** "Seberapa mudah simulasi ini bagi Anda?" (skala 1 sampai 5), opsional, tanpa data pribadi.
- **Uji tugas** dengan sekitar lima orang (selaras §4.11 C), diamati langsung, termasuk satu sesi dengan jaringan buruk yang disengaja.
- **Sinyal perilaku (agregat):** persentase simulasi yang ditinggalkan di tengah, jumlah ketukan berulang pada tombol yang sama, jumlah penyembunyian pewaktu, dan jumlah gangguan sambungan per sesi.
- **Skala kegunaan baku** (mis. System Usability Scale) pada tonggak besar.
- Hasil dibahas tiap rilis. Aturan di bagian A diubah bila data kita sendiri menunjukkan sebaliknya.

**E. Kriteria penerimaan (untuk pekerjaan (O))**
- Mode Ujian punya penunjuk waktu yang bisa disembunyikan, pilihan diingat, dan peringatan waktu yang tenang.
- Bilah sisa waktu (menyusut, hijau ke kuning ke merah dengan angka dan teks) dan bilah kemajuan soal ("Soal 12 dari 50", warna netral) tampil terpisah dan tidak bisa tertukar. Tidak ada kedip atau bunyi pada mode Ujian.
- Ikhtisar soal (terjawab, kosong, ragu-ragu) tersedia, dan pengguna bebas maju-mundur.
- Setiap jawaban tersimpan otomatis, termasuk saat jaringan putus, dan pengguna melihat status tersimpan dan koneksi.
- Jalur "Coba dulu" ada dan tidak mencatat hasil.
- Halaman hasil memakai bahasa yang fokus pada soal, menyertakan penjelasan dan satu langkah berikutnya, dan tidak memakai merah besar untuk hasil di bawah batas minimum.
- Konfirmasi kirim jawaban menampilkan ringkasan dan bisa dibatalkan.
- Anggaran kinerja (C) terpenuhi pada perangkat uji.
- Pertanyaan satu butir setelah simulasi aktif, dan hasilnya terlihat di dasbor admin secara agregat.

**Pertanyaan terbuka:**
- Penunjuk waktu tampil atau tersembunyi secara default (usulan: tampil, bisa disembunyikan).
- Apakah mode Ujian memperbolehkan pewaktu dimatikan sepenuhnya untuk latihan santai.
- Nada hasil di bawah batas minimum: apakah menampilkan "peringkat" atau persentase sama sekali pada percobaan pertama.
- Apakah pengukuran perilaku agregat perlu persetujuan pengguna (usulan: agregat tanpa identitas, dijelaskan di halaman privasi).

**Sumber riset yang dipakai:**
- Nielsen Norman Group, batas waktu respons 0,1 / 1 / 10 detik: https://www.nngroup.com/alertbox/response-times.html
- Nielsen Norman Group, 10 heuristik usability: https://www.nngroup.com/articles/ten-usability-heuristics/
- Laws of UX (beban kognitif, hukum Miller, hukum Hick, aturan puncak-akhir): https://lawsofux.com
- Nielsen Norman Group, aturan puncak-akhir: https://www.nngroup.com/articles/peak-end-rule/
- Cherif dkk., "Stress by Design? The Influence of Online Exam Interfaces on Student Anxiety", MuC 2025: https://doi.org/10.1145/3743049.3748538
- Moorman, Warriner, Whitehead, "Can we reduce anxiety of students sitting online exams?", Open University (2025): https://oro.open.ac.uk/102268
- Pilihan penunjuk waktu pada penilaian daring: SIGCSE 2023, https://sigcse2023.sigcse.org/details/sigcse-ts-2023-papers/55/Providing-a-Choice-of-Time-Trackers-on-Online-Assessments ; dokumentasi LMS (Blackboard, Brightspace) yang menyediakan tombol sembunyikan pewaktu
- W3C, WCAG 2.2, SC 2.5.8 Target Size (Minimum): https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum
- Retrieval practice, self-efficacy, dan memori (eksperimen umpan balik negatif): https://pmc.ncbi.nlm.nih.gov/articles/PMC9170123
- Tinjauan psikologi warna yang bergantung konteks dan budaya: https://uxdesign.cc/misconceptions-around-psychology-of-color-bd04b68c317d

**Di luar scope bagian ini:** proctoring, kamera, atau pengawasan; permainan dan gamifikasi (tidak dipakai di mode Ujian); perubahan isi soal.

### 4.13 Perkakas Desain dan Pagar Mutu UI

**Status:** panduan pemilihan, belum dikerjakan. Berasal dari tinjauan daftar 17 repo desain dan frontend (sebuah postingan Threads, Desember 2026). Setiap repo dinilai terhadap stack kita dan terhadap prinsip §4.11 dan §4.12. Penilaian memakai deskripsi repo di GitHub dan halaman publiknya. Belum ada yang dipasang atau dicoba di repo ini.

**Stack kita (penentu kecocokan):** simulator berupa satu berkas `index.html` dengan CSS dan JavaScript murni, situs dan admin memakai Laravel 12 + Filament + Tailwind 4 (Blade, bukan React). Simulator harus ringan dan cepat di HP kelas menengah (§4.12 C), jadi menambah pustaka berat tidak otomatis baik.

**A. Penilaian**

| # | Repo | Keputusan | Alasan dan cara pakai |
|---|---|---|---|
| 1 | UI UX Pro Max | Terbatas | Menghasilkan gaya, palet, dan font. Berguna untuk eksplorasi halaman beranda publik. Jangan dipakai untuk antarmuka simulasi dan admin, karena palet yang dihasilkan bisa bertabrakan dengan token warna makna (§4.11 B). |
| 2 | Taste Skill | Terbatas | Menahan tampilan "template AI" lewat pengaturan variasi tata letak, gerak, dan kepadatan. Hanya untuk beranda publik, dengan gerak dan kepadatan diset rendah. Gaya "premium dan mencolok" bertentangan dengan UI ujian yang tenang (§4.12). |
| 3 | Impeccable | **Ya, dengan syarat** | Perintah `audit` (aksesibilitas, kinerja, responsif, tema; temuan diurut P0 sampai P3) dan `critique` (tinjauan UX berskor) cocok untuk pekerjaan (N) dan (O). Syarat keamanan di bagian B. |
| 4 | Emil Kowalski Skills | **Ya, sebagian** | Pakai `review-animations`, `remove-animations`, `animation-performance`, `break-ui` (menguji data terburuk: nama panjang, daftar kosong), `mobile-native`, dan `learn-taste` (mencatat koreksi desain ke `DESIGN.md`). `find-animation-opportunities` boleh dipakai dengan syarat gerak tetap hemat (§4.12 A2). Jangan memasang semua 19 skill. |
| 5 | Penpot | Nanti | Alat rancang sumber terbuka. Tidak perlu sekarang. Pertimbangkan bila perlu mockup bersama dengan pemilik produk. |
| 6 | shadcn/ui | Tidak | Berbasis React, tidak cocok dengan Blade dan simulator berkas tunggal. |
| 7 | Tailwind CSS | Sudah dipakai | Sudah ada di situs dan admin. Tidak perlu memindahkan simulator ke Tailwind. |
| 8 | Radix UI | Hanya sebagai rujukan | React. Pola aksesibilitasnya (fokus di dalam dialog, navigasi keyboard, peran ARIA) dijadikan acuan, dan diwujudkan dengan elemen HTML bawaan seperti `<dialog>`. |
| 9 | Lucide | **Ya (usulan)** | Ikon outline konsisten, SVG, bisa disisipkan langsung tanpa pustaka JavaScript. Menjawab pertanyaan "pustaka ikon" di §4.11. Admin Filament bawaannya memakai set ikon lain, jadi samakan gaya (outline, ukuran, tebal garis) dan pastikan satu gaya di seluruh produk. Mobimku memverifikasi lisensi dan cara pemakaian sebelum dipilih. |
| 10 | Motion | Tidak | Tidak perlu. Transisi CSS cukup untuk gerak yang hemat dan menghormati `prefers-reduced-motion`. |
| 11 | Magic UI | Tidak | Efek animasi hiasan yang bertentangan dengan §4.12 dan berbasis React. |
| 12 | Floating UI | Nanti | Untuk tooltip atau popover yang tidak terpotong layar. Tambahkan hanya bila kebutuhan nyata muncul. |
| 13 | Sonner | Tidak | Toast React. Sistem pemberitahuan kita sendiri (§4.10) memakai pola serupa dengan kode sendiri. |
| 14 | dnd kit | Tidak | React, dan tidak ada kebutuhan seret-lepas saat ini. Filament sudah punya pengurutan bawaan. |
| 15 | Recharts | Tidak | React. Grafik admin memakai bawaan Filament. |
| 16 | Storybook | Tidak | Berlebihan untuk stack Blade. Alternatif ringan: satu halaman internal yang menampilkan token dan komponen beserta keadaan (memuat, kosong, galat, data panjang). |
| 17 | Playwright | **Ya** | Membuka peramban sungguhan untuk uji dan tangkapan layar. Menjadi dasar pagar mutu di bagian C. |

**B. Aturan memakai skill atau paket pihak ketiga (berlaku untuk agen pengembang mana pun)**
- Skill adalah instruksi yang dimuat ke agen, dan sebagian memasang skrip, hook, atau mengunduh biner. Perlakukan seperti dependensi: baca `SKILL.md` dan skrip pemasangnya sebelum memasang, kunci ke satu versi atau commit, dan catat sumbernya.
- Impeccable, menurut halaman proyeknya, dapat memasang hook yang memindai berkas UI yang diedit, mengunduh mesin biner ke `~/.impeccable/bin/`, mengambil katalog arah visual dari situs mereka, dan pada mode live dapat menjalankan CLI agen dengan persetujuan dimatikan. Jadi: gunakan hanya `audit` dan `critique` (baca-saja, di cabang terpisah), nonaktifkan hook dan mode live, dan tinjau apa yang ditulis ke `.impeccable/` sebelum meng-commit-nya.
- Skill tidak boleh mengubah §4.11, §4.12, §5, atau token warna makna. Bila saran skill bertentangan dengan PRD, PRD yang berlaku.
- Tidak ada skill yang mendapat akses ke rahasia produksi (`.env`, kunci, basis data). Tidak ada skill yang dijalankan terhadap sesi masuk mahasiswa atau admin sungguhan.
- Lisensi diperiksa (Apache 2.0 dan MIT sudah cocok untuk dipakai) dan hasilnya dicatat.

**C. Pagar mutu UI otomatis (usulan terkecil yang bernilai)**
Satu pekerjaan CI sederhana dengan Playwright (juga menjawab temuan "belum ada CI" dari tinjauan produksi):
1. Buka halaman kunci (beranda, daftar MK, layar simulasi, hasil, dan satu halaman admin) pada dua ukuran HP (mis. 360 × 640 dan 390 × 844) dan satu ukuran laptop.
2. Gagal bila ada galat konsol, permintaan jaringan yang gagal, atau teks meluap dari layar.
3. Jalankan pemeriksaan aksesibilitas otomatis (mis. axe-core) dan gagal pada pelanggaran kontras dan label.
4. Simpan tangkapan layar sebagai artefak untuk dibandingkan pada pull request.
5. Uji keadaan terburuk: nama MK panjang, daftar kosong, jaringan lambat, dan jawaban yang belum tersimpan.

Pemeriksaan otomatis menangkap sebagian masalah saja. Uji keterpahaman dengan manusia (§4.11 C) tetap wajib.

**D. Kriteria penerimaan**
- Pilihan alat di bagian A tercatat dan tidak ada pustaka React yang masuk tanpa keputusan baru.
- Bila Impeccable atau skill pihak ketiga dipakai, aturan bagian B terpenuhi dan dicatat di pull request.
- Pekerjaan CI bagian C berjalan pada setiap pull request yang menyentuh UI, dan hasilnya terlihat.
- Satu set ikon dipilih dan dipakai konsisten (menutup pertanyaan terbuka di §4.11).

**Pertanyaan terbuka:**
- Apakah beranda publik akan dirombak sehingga UI UX Pro Max dan Taste Skill dipakai (usulan: nanti, setelah (N) dan (O)).
- Siapa yang meninjau skill pihak ketiga sebelum dipasang (usulan: Mobimku, dengan persetujuan pemilik produk).

### 4.14 Beranda Publik (Rombak)

**Status (7 Des 2026):** tahap 1 dan rombak visual sudah dibangun. Beranda tamu sekarang halaman Blade tersendiri (`apps/web/resources/views/beranda.blade.php`), dirender di server dan berukuran sekitar 30 KB (sekitar 9 KB setelah gzip). Sebelumnya beranda tamu adalah simulator 104 KB dalam mode tamu yang menampilkan "Memuat bank soal…" sampai seluruh berkas terunduh.

Rombak visualnya, atas masukan pemilik produk bahwa tampilan terlalu sederhana:
- pita biru dengan kolom cari besar dan tiga catatan kepercayaan berikon;
- kartu MK;
- tangkapan layar asli layar simulasi dan halaman hasil, dibuat oleh `scripts/beranda-shots.py` dan dimuat lazy;
- mode latihan berikon;
- ajakan daftar di akhir halaman.

Untuk pengguna yang sudah login, bank soal di latar diunduh hanya saat browser menganggur, dan tidak sama sekali di mode hemat data atau 2G.

`vLanding` di simulator tetap dipakai untuk mode mandiri. Beranda tamu (`apps/web`) tidak lagi memakainya. Rombak ini mengikuti §4.11 (bahasa, warna, simbol), §4.12 (kenyamanan), dan §4.13 (perkakas).

**Tujuan satu kalimat:** mahasiswa yang datang menemukan mata kuliah (MK) miliknya dalam beberapa detik dan memulai satu simulasi. Halaman ini bukan brosur produk.

**A. Masalah beranda saat ini**

| Elemen sekarang | Masalah | Tindakan |
|---|---|---|
| Label kecil "Untuk mahasiswa UT · Administrasi Bisnis semester 5" | Terlalu spesifik dan kaku. Akan salah begitu program studi dan semester bertambah. Tulisan yang sama tertanam di tempat lain (langkah "Enam MK semester 5…", `crumb` "Administrasi Bisnis · Semester 5" di beranda masuk). | Hapus. Jangan menulis program studi atau semester tertentu di teks tetap. |
| Judul 17 kata: "Latihan UAS yang terasa seperti ujian sungguhan — bukan sekadar tebak-tebakan." | Panjang, memakai pola "bukan sekadar", tanda pisah, dan janji yang tidak bisa diukur. | Judul pendek (bagian B). |
| Paragraf pembuka yang padat | Empat klausa sekaligus. | Satu kalimat pendukung. |
| Deretan angka (jumlah MK, soal objektif, soal esai, 3 mode) | Angka pamer yang cepat usang dan tidak membantu keputusan. Pola "deretan statistik" khas halaman buatan AI. | Hapus. |
| Kartu simulasi hiasan dengan pewaktu palsu "58:14" | Hiasan, dan isinya palsu. | Ganti tangkapan layar produk yang asli (bagian C5), atau hapus. |
| "Kenapa ini ada": dua kolom merah "Tanpa" dan hijau "Dengan" | Memakai merah dan hijau (warna makna, §4.11 B1) untuk pemasaran, dan bernada menakut-nakuti. | Hapus. |
| "Fitur": enam kartu dengan simbol ⏱ ◧ § ◔ ⇄ ▷ | Simbol tanpa arti umum (§4.11 B4), enam kartu seragam, teks setara. | Ganti daftar singkat (bagian C4). |
| "Cara kerja" tiga langkah bernomor, "Privasi" tiga kartu centang | Pola tiga-tiga yang seragam. | Gabung menjadi teks singkat (C4, C6). |
| **"Mata kuliah tersedia"** menampilkan semua MK sebagai kartu | **Tidak skala.** Dengan ratusan MK, daftar kartu tidak muat dan tidak membantu. Judulnya juga tidak relevan lagi. | Ganti pencarian dan penelusuran (C2, C3). |
| Pita ajakan di bawah dengan tombol yang sama | Pengulangan ajakan. | Hapus. |
| Kartu terangkat saat disorot, kartu muncul bergiliran | Gerak hiasan (§4.12 A2). | Hapus. |

Ciri umum yang membuatnya terasa "buatan AI": tujuh bagian berurutan masing-masing dengan judul dan teks pengantar, kartu seragam, simbol hiasan, deretan angka, kalimat berpola kontras, dan tidak ada satu pun yang spesifik pada pengalaman mahasiswa UT. Rombak ini mengurangi, bukan menambah.

**B. Teks dan judul**
- **Judul (usulan utama):** "Latihan UAS untuk mata kuliah UT Anda".
  Alternatif untuk dipilih pemilik produk: "Latihan soal UAS Universitas Terbuka, per mata kuliah" atau "Cari mata kuliah Anda, lalu latihan UAS".
- **Satu kalimat pendukung:** "Soal latihan disusun dari BMP, lengkap dengan pembahasan dan rujukan halaman. Gratis."
- Aturan teks: sapaan "Anda" dan register formal (§4.11 A8); kalimat pendek; tidak memakai tanda pisah panjang untuk jeda gaya; tidak memakai pola "bukan sekadar X, tapi Y" atau "bukan A melainkan B"; tidak ada kata penguat tanpa bukti ("terbaik", "revolusioner", "sungguhan"). Setiap klaim harus bisa dibuktikan di produk. Contoh: "jumlah soal dan durasi mengikuti format UAS tiap MK" hanya ditulis bila format tiap MK memang diisi.
- Tidak ada program studi atau semester tertentu di teks tetap. Bila perlu menyebut cakupan, ambil angkanya dari basis data dan tulis kecil, mis. "Tersedia untuk 6 mata kuliah", yang otomatis menyesuaikan.

**C. Struktur halaman (satu kolom, rata kiri, banyak ruang kosong)**

```
[Masthead]   UO Simulator                                  Masuk   Daftar

[Hero]       Latihan UAS untuk mata kuliah UT Anda
             Soal latihan disusun dari BMP, lengkap dengan pembahasan
             dan rujukan halaman. Gratis.

             [ Cari mata kuliah atau kode, mis. EKMA4483        ]  <- aksi utama
             Belum punya akun? Daftar gratis

[Hasil]      (muncul saat mengetik)
             ADBI4441  Praktik Bisnis di Indonesia        50 soal · 60 menit
             ADBI4211  Manajemen Risiko dan Asuransi      ...
             Tidak menemukan MK Anda?  Minta ditambahkan

[Telusuri]   Per fakultas atau program studi  ->  semester  ->  daftar MK
             Baru ditambahkan: (5 MK)

[Contoh]     Dua tangkapan layar asli: layar simulasi dan halaman hasil.
             "Setiap pembahasan menunjuk ke modul, KB, dan halaman BMP."

[Mode]       Ujian: waktu berjalan. Belajar: pembahasan langsung.
             Evaluasi: fokus pada bagian yang masih lemah.

[Catatan]    Alat belajar independen, tidak berafiliasi dengan UT.
             Tidak pernah meminta kata sandi UT Anda. Riwayat hanya milik Anda.

[Footer]     Syarat · Privasi · Jadi kontributor · Kontak
```

1. **Satu aksi utama di atas lipatan: kolom pencarian MK.** Tinggi minimal 48 px di HP, label jelas, fokus terlihat. Tombol sekunder berupa tautan "Daftar gratis" dan "Masuk".
2. **Pencarian yang skala ke ratusan MK.** Cari berdasarkan kode atau nama, tidak peka huruf besar dan kecil, toleran terhadap salah ketik kecil dan spasi. Tampilkan paling banyak 8 hasil, ditambah tautan "Lihat semua (N)". Respons visual hampir seketika (§4.12 A2): gunakan indeks ringkas (kode, nama, program studi, ada atau tidaknya bank soal) yang dimuat setelah kolom mendapat fokus dan di-cache. Bila indeks menjadi terlalu besar, pindah ke pencarian di server dengan jeda 200 ms. Pola aksesibilitas: combobox dengan daftar hasil, navigasi panah dan Enter, jumlah hasil diumumkan lewat `aria-live`.
3. **Penelusuran sebagai pelengkap.** Fakultas atau program studi lalu semester lalu daftar MK, dengan paginasi. Satu bagian "Baru ditambahkan" berisi paling banyak 5 MK. Beranda tidak pernah memuat daftar penuh. Daftar penuh ada di halaman `/mata-kuliah` (pencarian, filter, paginasi).
   - **Adaptif untuk jumlah kecil.** Bila total MK 12 atau kurang, tampilkan semuanya langsung sebagai baris ringkas di bawah kolom pencarian, tanpa penelusuran. Ambang 12 dapat diatur.
4. **MK tanpa bank soal terhubung ke permintaan.** Hasil pencarian untuk MK yang belum punya bank soal menampilkan "Bank soal belum tersedia" dan tombol "Minta ditambahkan", yang membuat permintaan mahasiswa (MK Baru) dan memberi peluang bagi kontributor (§4.5). Bila pencarian tidak menemukan apa pun, tawarkan hal yang sama.
5. **Tangkapan layar asli, bukan gambar rekaan.** Dua gambar (layar simulasi dan halaman hasil dengan rujukan BMP) dibuat dari produk, diperbarui otomatis oleh pekerjaan Playwright (§4.13 C), dengan teks alternatif. Bila belum ada otomatisasinya, bagian ini ditunda, dan jangan diganti gambar tiruan.
6. **Mode latihan dan catatan kepercayaan sebagai teks singkat,** bukan kartu bergambar. Catatan kepercayaan memuat: independen dan tidak berafiliasi dengan UT, tidak meminta kata sandi UT, soal disusun dari BMP, riwayat tidak dibagikan, dengan tautan ke Privasi dan Syarat. Disclaimer ketidakberafiliasian tetap ada (selaras §5).
7. **Hapus:** label kecil, deretan angka, kolom Tanpa/Dengan, kartu fitur, langkah bernomor, kartu privasi, pita ajakan, daftar semua MK, kartu pewaktu hiasan, animasi kartu bergiliran dan efek terangkat.

**D. Tampilan**
- Rata kiri, kolom teks sempit (sekitar 65 karakter), satu warna aksen (kuning, keputusan pemilik 9 Des 2026; lihat §4.11 B1) hanya untuk aksi utama. Tidak ada gradien, bayangan tebal, kartu di dalam kartu, atau simbol hiasan. Tanpa merah atau hijau pemasaran.
- Tipografi: satu pasangan huruf yang sudah dipakai, ukuran judul wajar (tidak raksasa), teks dasar minimal 16 px di HP.
- Ikon hanya bila memberi arti dan selalu berlabel (set ikon dari §4.13 A9).
- Gerak: hanya perubahan warna pada fokus dan sorot. Patuh pada `prefers-reduced-motion`. Mode gelap tetap didukung.
- Eksplorasi visual boleh memakai Taste Skill (pengaturan variasi dan gerak rendah) atau UI UX Pro Max, dengan batas §4.13 B. Hasilnya tetap harus lolos daftar ini.

**E. Teknis dan kinerja**
- Beranda tidak memuat bank soal. Halaman terbaca dan kolom pencarian bisa dipakai dalam 1 detik pada jaringan seluler menengah (anggaran §4.12 C).
- Judul halaman, deskripsi meta, dan Open Graph yang mencerminkan judul baru, agar tautan yang dibagikan di WhatsApp tampil rapi.
- **Tahap 2:** halaman publik per MK (`/mata-kuliah/KODE`) berisi nama, program studi, format simulasi, jumlah soal, dan tombol "Coba sekarang", agar mahasiswa yang mencari "latihan soal KODE" menemukan halaman yang tepat. Tidak ada teks BMP atau soal di halaman publik (§5).
- **Sinyal permintaan:** catat kata kunci pencarian yang tidak menemukan hasil, secara agregat dan tanpa identitas pengguna, sebagai masukan untuk permintaan MK baru dan peluang kontributor. Batasi panjang kata kunci dan jelaskan di halaman Privasi.
- Beranda masuk (`vHome`): hapus teks tetap "Administrasi Bisnis · Semester 5" dan tampilkan hanya "MK yang saya ambil" (sudah ada di §4.4), bukan semua MK.

**F. Kriteria penerimaan**
- Judul tidak lebih dari 10 kata, tidak memuat program studi atau semester, dan tidak memakai pola "bukan sekadar".
- Kolom pencarian ada di atas lipatan pada HP 360 px, bisa dipakai keyboard dan pembaca layar, dan menampilkan hasil nyaris seketika.
- Pada basis data 500 MK uji, beranda tetap cepat dan tidak menampilkan daftar penuh. Pada 6 MK, semuanya tampil sebagai baris ringkas.
- MK tanpa bank soal menampilkan tombol "Minta ditambahkan" yang membuat permintaan.
- Elemen yang dihapus di C7 tidak ada lagi. Tidak ada angka pamer, tidak ada merah atau hijau pemasaran, tidak ada simbol tanpa label.
- Tidak ada teks tetap yang menyebut program studi atau semester tertentu di beranda publik maupun beranda masuk.
- Lolos pekerjaan CI Playwright (§4.13 C) di dua ukuran HP dan laptop, mode terang dan gelap.
- Uji keterpahaman dengan sekitar lima mahasiswa: mayoritas menemukan MK mereka dan memulai simulasi tanpa bantuan dalam kurang dari satu menit (§4.11 C).

**Pertanyaan terbuka:**
- Pilihan judul (usulan utama atau salah satu alternatif).
- Apakah menampilkan satu baris angka kecil ("Tersedia untuk N mata kuliah"). Usulan: ya, kecil dan otomatis.
- Apakah tangkapan layar asli dipasang pada rilis pertama atau menunggu CI Playwright. Usulan: menunggu, tanpa gambar tiruan.
- Prioritas halaman publik per MK (tahap 2).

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
- **(I) Ekstensi untuk kontributor** — *tahap 1 selesai 7 Des 2026 sebagai 0.3.0 (lihat status §4.7); tahap 2 dan listing store menunggu keputusan.* (spesifikasi di §4.7). **Tahap 1** (tab Kontribusi dan Bantuan, kartu langkah berikut, cek pembaruan lewat `versi.json`, aksesibilitas, panduan mulai cepat, kesiapan store) tidak butuh izin baru dan bisa langsung dikerjakan. **Tahap 2** (ringkasan akun hanya-baca) menunggu prototipe cookie sesi dan dibatalkan bila butuh token tersimpan. Listing Chrome Web Store (Private) ditunda sampai berkas kesiapan siap dan akun pengembang tersedia.
- **(J) Afiliasi & atribusi undangan — fondasi** — *selesai 7 Des 2026 (lihat status §4.8)* (spesifikasi di §4.8): kode personal dan kampanye, tautan undangan, pelekatan pengundang ↔ akun yang diundang, halaman Undang teman, laporan dan pengelolaan di admin. Tidak bergantung pada pembayaran dan bisa langsung dikerjakan.
- **(K) Manfaat afiliasi** — *ditunda*: trial untuk penerima kode dan imbalan untuk pengundang saat pengguna yang diundang membeli langganan atau kredit. Bergantung pada batas fitur gratis dan berbayar, model langganan atau top-up, dan sistem pembayaran (H). Imbalan tetap hanya internal (kredit akun atau masa langganan). Aturan dan angkanya masih bisa berubah dan diputuskan terpisah.
- **(L) Berbagi akun & keamanan akun, tahap awal** — *selesai 7 Des 2026 (lihat status §4.9); bagian F tetap ditunda.* (spesifikasi di §4.9). Berbagi akun mahasiswa ditoleransi, tidak ditegakkan, dan akun yang ditandai hanya menerima pesan ramah. **Bisa langsung:** sesi aktif per perangkat (memperbaiki penimpaan ujian yang berjalan), label "akun aktif", dan keamanan akun dasar (2FA admin dan penyusun, ganti password mencabut sesi lain). **Setelah (J) dan (M):** ajakan "Belajar bersama?" dan pesan untuk akun yang ditandai berbagi (B2) yang mengarah ke afiliasi, dengan teks manfaat dari konfigurasi sampai (K) diputuskan. **Ditunda:** opsi penegakan (batas perangkat, verifikasi perangkat baru lewat email, laporan akun dipakai bersama), dengan pemicu di §4.9.
- **(M) Sistem notifikasi** — *bagian dalam aplikasi selesai 7 Des 2026 (lihat status §4.10); email menunggu SMTP.* Catatan awal: *belum dikerjakan sebagai sistem umum* (spesifikasi di §4.10; fondasi sebagian ada: tabel `notifications`, `UserNotice`, notifikasi admin Filament). **Bagian dalam aplikasi bisa langsung dikerjakan** (layanan `Notifier`, lonceng, halaman `/pemberitahuan`, preferensi, pengumuman admin, notifikasi di simulator) dan menjadi prasyarat pesan akun berbagi (§4.9 B2), ajakan afiliasi, dan "bank soal tersedia" (§4.5). **Email menunggu SMTP produksi.**
- **(N) Audit bahasa, warna, dan simbol UI** — *sebagian besar selesai (7 Des 2026)*: istilah glosarium di simulator, situs, dan admin; warna penanda jenis soal tanpa warna makna; menu admin per alur kerja (Manajemen, Konten, Kontributor, Kebutuhan konten) dengan penjelas satu kalimat; daftar periksa UX di `.github/pull_request_template.md`. **Belum:** uji keterpahaman dengan sekitar lima orang (perlu pemilik produk), label lonceng bawaan Filament masih "Notifikasi", dan aksesibilitas ekstensi (dikerjakan bersama (I)). Spesifikasi dan glosarium di §4.11. Menerapkan istilah baku, memperbaiki warna penanda jenis soal yang bertabrakan dengan warna makna, mengelompokkan menu admin per alur kerja, menambah penjelas satu kalimat di tiap halaman admin, dan menambah daftar periksa UX di templat pull request. Bisa langsung dikerjakan, dan sebaiknya selesai sebelum fitur baru (J), (L), (M), (I) menambah lebih banyak istilah dan menu.
- **(O) Penerapan aturan kenyamanan ke simulator** — *selesai (7 Des 2026)*. Bagian 1: antrean simpan di perangkat dengan coba ulang otomatis dan indikator Tersimpan/Terputus; pewaktu yang bisa disembunyikan dengan bilah sisa waktu; bilah kemajuan biru; penanda Ragu-ragu dengan ikon; konfirmasi kumpulkan dengan lompatan ke soal kosong/ragu-ragu; halaman hasil yang suportif. Bagian 2: jalur "Coba dulu" (5 soal, 5 menit, tidak dicatat dan tidak disimpan), pengingat sisa waktu yang bisa diatur (10 dan 1 menit / 1 menit / tanpa), pertanyaan satu butir kemudahan setelah simulasi (tabel `ease_ratings` tanpa identitas, statistik di dasbor admin), dan pengukuran anggaran kinerja (pindah soal median 46 ms, pilih jawaban 42 ms pada CPU 4× lebih lambat). **Belum:** sinyal perilaku agregat (§4.12 D) dan uji dengan sekitar lima pengguna. (Spesifikasi di §4.12.)
- **(P) Perkakas desain dan pagar mutu UI** — *sebagian besar selesai (7 Des 2026)*: workflow `.github/workflows/ui.yml` (feature test + `scripts/ui-check.py`: HP 360 dan 390 px, laptop, terang dan gelap; gagal pada galat JS/konsol, HTTP >= 400, luapan horizontal, dan pelanggaran axe-core kontras/label/nama tombol-tautan/alt; tangkapan layar sebagai artefak; keadaan terburuk lewat `UiCheckSeeder`: MK bernama sangat panjang tanpa bank soal). Set ikon **Lucide** (ISC) dipakai di simulator sebagai SVG sisipan, garis 1,75 agar serasi dengan Heroicons outline bawaan Filament di admin. Pemeriksaan pertama menemukan dan memperbaiki tiga masalah kontras mode gelap dan satu tata letak nama MK panjang. **Belum:** audit baca-saja Impeccable/Emil Kowalski (§4.13 B), jaringan lambat dan jawaban belum tersimpan di CI (sudah ada sebagai uji lokal), halaman internal token dan komponen.
- **(Q) Rombak beranda publik** — *tahap 1 selesai (7 Des 2026)*: judul "Latihan UAS untuk mata kuliah UT Anda", satu kalimat pendukung, kolom pencarian MK (combobox ARIA, toleran salah ketik satu huruf, maks. 8 hasil + Lihat semua) sebagai aksi utama; ≤ 12 MK tampil langsung sebagai baris ringkas, lebih dari itu indeks ringkas berversi `/mk-indeks.json` (diambil saat kolom dipakai, disimpan browser) + penelusuran program studi → semester + Baru ditambahkan (5); MK tanpa bank soal dan pencarian kosong mengarah ke "Minta ditambahkan" (daftar → permintaan tercatat otomatis setelah memilih prodi); kata kunci tanpa hasil dicatat agregat di `search_misses` dan tampil di halaman admin Kebutuhan vs Ketersediaan Soal; semua elemen C7 dihapus; meta dan Open Graph baru; teks tetap prodi/semester dihapus dari beranda masuk. Diukur pada 501 MK: beranda siap dipakai 0,97 dtk (4G lambat, CPU 4×), indeks 31 KB (≈ 4 KB gzip). **Belum:** tangkapan layar asli (menunggu otomatisasi), tautan Kontak (perlu alamat dari pemilik produk), halaman publik per MK (tahap 2), uji dengan sekitar lima mahasiswa.

**Urutan pengerjaan yang disarankan** (rekomendasi, bukan komitmen jadwal; pemilik produk boleh mengubah):
0. **Prasyarat operasional (bukan fitur):** isi bagian 5 Perjanjian Kontributor (draf siap tinjau di `docs/draf-perjanjian-bagian-5.md`) atau sembunyikan halamannya, aktifkan SMTP dan `UO_VERIFY_EMAIL`, hapus akun uji dari dasbor, perbaiki jumlah soal PRD versus bank, arahkan `/login` ke `/masuk`. Ini membuka formulir kontributor dan membersihkan angka.
1. **(O) Kenyamanan ujian.** Dampak terbesar pada kepercayaan mahasiswa (simpan otomatis, pewaktu yang bisa disembunyikan, ikhtisar soal). Sudah ada cabang yang berjalan.
2. **(P) Pagar mutu UI: CI Playwright dan set ikon.** Kecil, dikerjakan sebelum perubahan UI berikutnya agar setiap perubahan ikut terperiksa (galat konsol, HP 360 px, kontras). Menyiapkan tangkapan layar asli untuk (Q).
3. **(Q) Rombak beranda publik.** Bergantung pada glosarium (N) dan ikon (P). Termasuk indeks pencarian MK dan tombol "Minta ditambahkan", yang juga memberi sinyal permintaan untuk kontributor.
4. **(M) Sistem notifikasi umum**, lalu **(J) afiliasi**, lalu **(L) berbagi akun dan keamanan.** Urutan ini karena pesan akun ditandai (L) dan ajakan "Belajar bersama?" memakai sistem pemberitahuan (M) serta kode undangan (J).
5. **(I) Ekstensi untuk kontributor, tahap 1.** Tidak bergantung pada yang lain dan dapat berjalan paralel kapan saja. Tahap 2 menunggu bukti bahwa sesi platform bisa dipakai tanpa menyimpan token.
6. **(H) dan (K)** menunggu keputusan model langganan.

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
- Begitu §4.9 ada: dua orang yang memakai satu akun tidak lagi saling menimpa ujian yang berjalan, pemakai bersama diajak membuat akun sendiri lewat afiliasi, metrik menyebut "akun aktif", dan akun admin, penyusun, serta kontributor terlindungi 2FA tanpa ada penegakan atau pelacakan perangkat terhadap akun mahasiswa. Akun yang ditandai berbagi menerima pesan yang ramah dan tidak menuduh.
- Begitu §4.10 ada: semua fitur mengirim pemberitahuan lewat satu sistem, pengguna punya pusat notifikasi dan bisa mengatur kategori opsional, admin bisa membuat pengumuman bersegmen, dan tidak ada pesan yang mengganggu ujian yang sedang berjalan.
- Begitu §4.11 diterapkan: pengguna dan admin baru bisa menyelesaikan tugas utama tanpa bantuan, istilah konsisten di seluruh produk, warna dan simbol punya arti yang sama di mana pun, dan tidak ada informasi yang hanya disampaikan lewat warna.
- Begitu §4.12 diterapkan: mahasiswa tidak kehilangan jawaban saat gangguan, bisa mengendalikan penunjuk waktu, dan melihat hasil dengan bahasa yang suportif. Skor kemudahan satu butir setelah simulasi dipantau tiap rilis dengan target yang ditetapkan pemilik produk.
- Begitu §4.14 diterapkan: mahasiswa baru menemukan MK mereka lewat pencarian dalam beberapa detik, beranda tetap cepat dan relevan walau MK bertambah menjadi ratusan, dan tidak ada teks tetap yang terikat pada satu program studi atau semester.
