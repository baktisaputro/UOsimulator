# Rencana migrasi klien ke NSH (Native Shell)

Status: **draf rencana**, menunggu keputusan pemilik produk. Disusun 9 Desember 2026.
Tujuan: satu basis kode klien untuk **aplikasi Android dan iOS** (dan desktop bila perlu), dibangun dengan [NSH](https://nsh.dev) dari Longbridge, sejak tahap awal sebelum fitur bertambah banyak.

---

## 1. Ringkasan keputusan

| Hal | Keputusan yang diusulkan |
|---|---|
| Yang dimigrasi | **Klien simulator mahasiswa** (beranda, pilih MK, Ujian/Belajar/Evaluasi, hasil, riwayat, pemberitahuan, profil). |
| Yang **tidak** dimigrasi | Server Laravel (tetap menjadi API dan sumber data), panel admin/kontributor Filament, halaman kontribusi, beranda publik (SEO), ekstensi Chrome. |
| Platform pertama | **Android** (bisa dibangun dari Linux/CI yang ada). iOS menyusul (butuh macOS + Xcode + akun Apple Developer). |
| Versi web | **Simulator web yang sekarang tetap dipakai di browser.** Build web NSH baru dipertimbangkan setelah diukur (lihat §6). |
| Autentikasi aplikasi | **Token Bearer** (pola yang sama dengan sambungan ekstensi 0.4.0), bukan cookie. |
| Cara kerja | Bertahap dengan **gerbang keputusan** di setiap fase. Fase 0 (spike) menentukan lanjut atau tidak. |

Alasan inti: NSH menulis tampilan sekali dalam TSX lalu merender **komponen asli** tiap platform (UIKit di iOS, Android views), dengan inti Rust. Ini menjawab kebutuhan "rilis crossplatform" dan usulan memakai Rust, tanpa membuat dua aplikasi mobile terpisah.

---

## 2. Fakta NSH yang menjadi dasar rencana

Dicek 9 Desember 2026 dari dokumentasi resmi dan repositori. Semua dapat berubah karena NSH masih 0.x.

| Topik | Fakta | Sumber |
|---|---|---|
| Platform | iOS 15+, Android 8 (API 26)+, macOS 14+, Windows 10 1809+, Linux (GTK 4.14+), web | [platforms](https://nsh.dev/docs/platforms), [installation](https://nsh.dev/docs/installation.md) |
| Bahasa aplikasi | TSX (dijalankan QuickJS di perangkat), Rust, atau TSX + crate Rust di `ext/` | [project-structure](https://nsh.dev/docs/project-structure.md) |
| Model UI | Reaktivitas gaya SolidJS (`signal`, `computed`, `effect`); komponen berjalan sekali. **Tidak ada DOM** (`document`/`window`), paket npm yang menyentuh DOM tidak jalan | [modules/nsh](https://nsh.dev/modules/nsh.md) |
| Komponen | `View`, `Text`, `Scroll`, `List` (virtual), `Input`, `Button`, Checkbox/Radio/Switch, `Dialog`, `Sheet`, `Tabs`, `Progress`, `Plot` (grafik), `Canvas`, `WebView`, navigasi `NavStack` | [llms.txt](https://nsh.dev/llms.txt) |
| Gaya | Objek gaya bertipe + kelas Tailwind; flexbox, grid; tema gaya shadcn; mode gelap `appearance: system` | [project-structure](https://nsh.dev/docs/project-structure.md) |
| Jaringan | `fetch` standar di atas tumpukan jaringan platform; `AbortSignal.timeout`; host harus diizinkan di `capabilities` | [networking](https://nsh.dev/docs/networking.md), [sandbox](https://nsh.dev/docs/sandbox-and-capabilities.md) |
| Penyimpanan | `Storage` kunci-nilai (setara localStorage), **±5 MB per aplikasi** | [modules/nsh](https://nsh.dev/modules/nsh.md) |
| Status jaringan | `network()` → `online`, jenis koneksi | [modules/nsh](https://nsh.dev/modules/nsh.md) |
| Paket Android | `nsh package --target android` → `.apk`, `--format aab` untuk Play Store, tanda tangan dengan keystore; **bisa dari Linux** | [packaging](https://nsh.dev/docs/packaging.md) |
| Paket iOS | Butuh **macOS + Xcode**; `.ipa` bertanda tangan | [packaging](https://nsh.dev/docs/packaging.md) |
| Web | Render HTML/CSS, situs statis; **±1,1 MB** unduhan untuk aplikasi komponen inti; tanpa SSR | [web](https://nsh.dev/docs/web.md) |
| Uji | `nsh test` (TS), `cargo test` (Rust), uji UI dengan `testID` | [llms.txt](https://nsh.dev/llms.txt) |
| Lisensi, pengelola | Apache-2.0, Longbridge | [github.com/longbridge/nsh](https://github.com/longbridge/nsh) |
| Kematangan | Repositori dibuat **14 Oktober 2026** (±2 bulan), tag terbaru v0.9.0, sangat aktif (commit harian, ±100 kontributor) | GitHub API |

**Belum terdokumentasi** (harus dijawab di Fase 0):
- perilaku cookie (`Set-Cookie`) di aplikasi native;
- penyimpanan aman (Keychain/Keystore) untuk token;
- tugas latar belakang;
- aturan pembaruan OTA terhadap kebijakan Play Store dan App Store;
- kebijakan kompatibilitas antarversi;
- angka ukuran aplikasi dan kinerja di HP kelas bawah.

---

## 3. Kondisi aplikasi sekarang (inventaris)

| Bagian | Isi | Nasib |
|---|---|---|
| Simulator (`apps/uo-simulator/index.html`) | 1 berkas, vanilla JS, 53 fungsi, ±121 KB (±37 KB gzip). Layar: landing, home, setup, exam, result. Mode Ujian, Belajar, Evaluasi. 6 jenis soal. Grafik SVG sederhana. | **Ditulis ulang** di NSH. Logika dipindah ke modul TS bersama (§5 Fase 2). |
| Antrean offline | Setiap perubahan ditulis ke antrean perangkat (localStorage `uosim:`), dikirim ke server, dicoba ulang bila gagal. | Dipertahankan di NSH dengan `Storage` + `network()`. |
| API JSON (sesi cookie) | `/api/bootstrap`, `/api/bank/{code}`, `/api/attempts`, `/api/attempts/{id}`, `/api/pemberitahuan`, `/api/kemudahan`, `/api/ajakan`, `/api/active` (sesi per perangkat), `/api/favorit/{code}`, `/api/client-log`, `/mk-indeks.json`, `/cari-kosong` | Dibuat **versi token** `/api/v1/...` (§4). |
| Halaman Blade | masuk, daftar, profil, mata kuliah, pengaturan kata sandi/notifikasi, pemberitahuan, undang, kontribusi | Untuk aplikasi: perlu padanan **JSON** (masuk/daftar/profil/MK/pengaturan). Halaman web tetap ada. |
| Data | 7 bank, 297 soal, total ±172 KB (rata-rata ±24 KB/MK) | Muat dalam batas `Storage` 5 MB (cukup untuk ±100 MK terdaftar). |
| Panel Filament, kontribusi, ekstensi | Admin dan kontributor | **Tidak** dimigrasi. |

---

## 4. Arsitektur sasaran

```
┌──────────────── Klien ────────────────┐        ┌──────────── Server (tetap) ────────────┐
│ Aplikasi NSH (Android, iOS)           │ Bearer │ Laravel: /api/v1 (token)               │
│  ├─ ui/      TSX, komponen nsh/base   │ ─────► │          /api/*  (sesi cookie, web)    │
│  ├─ core/    logika simulator (TS)    │        │ Filament panel, kontribusi, beranda    │
│  └─ data/    API client, antrean      │        │ MariaDB                                │
│ Simulator web sekarang (browser)      │ cookie │                                        │
│  └─ memakai core/ yang sama (Fase 2)  │ ─────► │                                        │
└───────────────────────────────────────┘        └────────────────────────────────────────┘
```

**Struktur repo yang diusulkan**
- `packages/uo-core/`: logika murni dalam TypeScript, tanpa DOM, tanpa NSH. Isinya penilaian, pengacakan soal, aturan mode, batas minimum nilai, ringkasan hasil, dan format antrean.
- `apps/uo-app/`: aplikasi NSH (`nsh.json`, `App.tsx`, `ui/`, `data/`).
- `apps/uo-simulator/`: simulator web sekarang, yang lambat laun memakai `uo-core`.

**API v1 untuk aplikasi**
- `POST /api/v1/masuk` → token akses, plus refresh bila diperlukan. `POST /api/v1/daftar`, `POST /api/v1/keluar`.
- Padanan JSON untuk bootstrap, bank, attempts, pemberitahuan, active, favorit, profil, mata kuliah, dan pengaturan.
- Pola token sama dengan `extension_tokens`: hanya hash SHA-256 yang disimpan, ada masa berlaku, bisa dicabut dari halaman Profil > Perangkat, dan langsung mati bila kata sandi diganti (PRD §4.9 E).
- Tanpa sesi, cookie, atau CSRF. Dibatasi laju. Berversi `/v1` agar aplikasi lama di HP pengguna tetap jalan saat API berubah.
- Respons mengikuti bentuk yang dipakai simulator sekarang, agar `uo-core` bisa dipakai bersama.

**Keamanan dan privasi (PRD §5)**
- Tidak ada kredensial UT dan tidak ada pelacak pihak ketiga. `capabilities.hosts` hanya berisi `uo.glogor.com`.
- Token disimpan di Keychain/Keystore. Bila NSH belum menyediakannya, buat modul Rust kecil. Menyimpan token di `Storage` biasa hanya boleh sebagai cadangan sementara, dengan risiko yang dicatat.
- Notifikasi push lewat FCM/APNs berarti melibatkan layanan Google/Apple: **keputusan terpisah** (§8). Sementara itu pemberitahuan diambil saat aplikasi dibuka.

---

## 5. Fase dan gerbang keputusan

### Fase 0: Spike kelayakan (±1 minggu)
Aplikasi NSH kecil yang:
1. masuk ke API (endpoint uji token);
2. mengunduh satu bank;
3. menampilkan satu soal pilihan ganda dan menilainya;
4. menyimpan jawaban di antrean `Storage`;
5. mengirimnya saat online.

Paket `.apk` diuji di emulator Android kelas bawah (2 GB RAM, Android 8–10).

**Diukur:**
- ukuran APK;
- waktu buka pertama;
- memori;
- kelancaran gulir 50 soal;
- perilaku saat offline lalu online.

**Dijawab:** semua butir "belum terdokumentasi" di §2.
**Gerbang:** lanjut bila APK ≤ 25 MB, buka pertama ≤ 3 detik di emulator kelas bawah, tidak ada penghalang untuk token aman dan antrean. Bila gagal, kembali menimbang PWA atau Tauri 2.

### Fase 1: API v1 berbasis token (±1 minggu)
**Status 9 Desember 2026: selesai di sisi server.** Endpoint dan aturannya ada di `docs/api-v1.md`, kartu Profil > Perangkat sudah tersedia, dan API v1 dijaga oleh 8 tes fitur. Tidak ada perubahan perilaku untuk web. Profil, pengaturan, dan undangan di aplikasi menyusul di Fase 4.

- Endpoint §4 dengan tes fitur.
- Halaman Profil > Perangkat untuk mencabut token.

**Gerbang:** semua tes lolos, tanpa perubahan perilaku untuk web.

### Fase 2: Ekstrak `uo-core` (±1–2 minggu)
**Status 9 Desember 2026: tahap pertama selesai.** Penilaian, paket soal, statistik, format, dan pencarian sudah di `packages/uo-core`, dengan golden identik untuk 297 soal. Skrip web naik +2,6% gzip. **Tahap kedua selesai 9 Desember 2026:** antrean sinkron/offline (`createSyncQueue`, penyimpanan dan jaringan disuntikkan) dan rekap layar hasil (`resultRecap`, `reviewList`) juga sudah di `uo-core`, dengan golden identik terhadap kode lama untuk 576 kombinasi rekap dan 19 skenario antrean. Simulator web tinggal adaptor tampilan. Skrip utama naik +2,5% gzip pada tahap ini.

- Pindahkan logika dari `index.html` ke `packages/uo-core` (TypeScript), dengan **uji golden**: hasil penilaian dan ringkasan untuk 297 soal sekarang harus identik.
- Simulator web memakai `uo-core` lewat build kecil (esbuild), dengan ukuran tetap dijaga sekitar 40 KB gzip.

**Gerbang:** `ui-check`, `overlap-check`, dan uji golden lolos. Ukuran simulator web tidak naik lebih dari 10%.

### Fase 3: MVP aplikasi Android (±3–4 minggu)
- Layar: masuk/daftar, pilih MK, beranda (kartu MK, favorit), setup, ujian (timer, navigasi soal, tandai), hasil (posisi nilai, penguasaan per modul, riwayat), pemberitahuan.
- Mengikuti gaya yang sudah ada: kartu biru tua, tombol kuning, mode gelap.
- Antrean offline dan sesi per perangkat (`/active`).
- Uji `nsh test` dan uji UI dengan `testID`.
- Distribusi: APK uji internal, lalu jalur *internal testing* Google Play.

**Gerbang:** alur ujian penuh berjalan offline dan online, tidak ada data hilang saat aplikasi ditutup paksa, dan 10 penguji mahasiswa memberi masukan.

### Fase 4: Kesetaraan fitur dan rilis Android (±2–3 minggu)
- Profil, undang, pengaturan notifikasi, aksesibilitas (TalkBack), tautan dalam (`links` App Links ke `uo.glogor.com`).
- Rilis ke Google Play (AAB bertanda tangan).

**Gerbang:** fitur setara dengan web untuk mahasiswa, tanpa galat kritis 2 minggu di jalur uji.

### Fase 5: iOS (±1–2 minggu setelah Fase 4)
Butuh Mac (atau runner macOS di CI) dan akun Apple Developer. Kodenya sama; pekerjaannya berupa penyesuaian safe area, tanda tangan, dan TestFlight.

### Fase 6: Evaluasi build web NSH (opsional)
Bandingkan build web NSH (±1,1 MB) dengan simulator sekarang (±37 KB gzip) di jaringan 3G lambat. Simulator web baru diganti hanya bila angka waktu-buka setara. Beranda publik tetap Blade demi SEO (NSH tanpa SSR).

---

## 6. Mengapa simulator web tidak langsung diganti

Prioritas proyek adalah **efisiensi untuk HP lambat**. Simulator web sekarang terbuka cepat karena kecil (±37 KB gzip) dan bank disimpan permanen di browser. Build web NSH minimal ±1,1 MB, sekitar 30 kali lebih besar. Untuk aplikasi yang dipasang, ukuran ini dibayar sekali saat instal. Untuk browser, ukuran ini dibayar setiap kali cache kosong. Karena itu migrasi dimulai dari aplikasi native, dan web menunggu pengukuran (Fase 6).

---

## 7. Risiko dan mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| NSH baru ±2 bulan, versi 0.x, perubahan API sering | Pembaruan bisa merusak build | Kunci versi di `nsh.json` (`"nsh"`); naik versi terjadwal (mis. per bulan) lewat PR dengan uji penuh. Logika di `uo-core` bebas NSH sehingga yang terdampak hanya lapisan UI. |
| Proyek berhenti dikembangkan | Terjebak di kerangka mati | `uo-core` dan API v1 tetap berguna untuk jalur lain (Tauri 2, Flutter, PWA). Keluarnya terbatas pada lapisan UI. |
| Kinerja QuickJS di HP murah | Terasa lambat | Diukur di Fase 0. Bagian berat (penilaian massal, statistik) bisa dipindah ke Rust (`ext/`). |
| Batas `Storage` ±5 MB | Bank atau riwayat tidak muat | Simpan hanya bank MK yang diikuti (±24 KB/MK), riwayat versi ringkas, buang yang paling lama tak dipakai (LRU). Pantau di uji. |
| Token aman belum terdokumentasi | Token bocor bila perangkat disusupi | Modul Rust Keychain/Keystore. Token bisa dicabut dan berumur terbatas. |
| Cookie native belum terdokumentasi | Sesi tidak stabil | Aplikasi memakai Bearer, tidak bergantung pada cookie. |
| OTA (pembaruan TSX tanpa rilis toko) | Melanggar kebijakan toko bila disalahgunakan | Hanya untuk perbaikan, bukan fitur besar. Kebijakan Play/App Store ditinjau sebelum dipakai. |
| iOS butuh macOS | Tidak bisa dibangun di server sekarang | Runner macOS GitHub Actions atau Mac fisik di Fase 5. |
| Dua klien selama transisi | Kerja ganda | `uo-core` dipakai bersama. Fitur baru untuk mahasiswa ditulis di `uo-core` dulu. |
| Keterampilan tim (TSX/reaktivitas Solid) | Kurva belajar | Spike Fase 0 sekaligus menjadi bahan belajar. Pola komponen didokumentasikan di `apps/uo-app/README.md`. |

---

## 8. Keputusan yang dibutuhkan dari pemilik produk

1. Setuju dengan cakupan §1: hanya klien mahasiswa, server dan panel tetap.
2. Nama aplikasi dan ID paket, mis. `com.glogor.uosimulator`.
3. Akun Google Play Developer (biaya sekali) dan, untuk Fase 5, Apple Developer (tahunan) beserta akses Mac.
4. Notifikasi push lewat FCM/APNs (melibatkan layanan Google/Apple) atau cukup ambil saat aplikasi dibuka.
5. Target Android minimum 8 (API 26), sesuai NSH.
6. Lanjut ke Fase 0 (spike ±1 minggu) sebelum komitmen penuh.

---

## 9. Proses pengembangan (SDLC) untuk aplikasi

- **Cabang dan PR:** sama seperti sekarang. Merge dan rilis tetap menunggu persetujuan per PR.
- **CI (GitHub Actions, Linux):** `nsh test`, uji golden `uo-core`, lalu `nsh package --target android` (APK debug sebagai artefak). iOS memakai runner macOS mulai Fase 5.
- **Versi:** aplikasi memakai semver. API memakai `/v1`, dan aplikasi lama tetap didukung minimal 6 bulan setelah `/v2` muncul.
- **Rilis:** APK internal, lalu Play *internal testing*, *closed testing*, dan produksi bertahap (persentase).
- **Pemantauan:** galat aplikasi dikirim ke `/api/v1/client-log` milik sendiri, tanpa layanan pelacak pihak ketiga (PRD §5).
