# Tindak lanjut audit antislop 001 (9 Desember 2026)

Permintaan pemilik: "perbaiki semua, aksi utama kuning". Ke-16 temuan diperbaiki di cabang `fix/audit-antislop-001`.

## Keputusan pemilik yang dicatat

- Aksi utama = tombol kuning penuh (#ffc928, teks #1b1b1b) di situs, simulator, landing, halaman galat, dan panel. Tertulis di PRD §4.11 B1, B5, dan bagian Tampilan landing.
- Kuning sebagai tombol tidak berarti waspada. Penanda waspada selalu memakai ikon dan teks.
- Satu tombol kuning per layar. Aksi lain berupa tombol bergaris: "Coba dulu", "Kumpulkan" di lembar jawaban, "Bagikan", dan "Daftar" di header situs.

## Status per temuan

| # | Temuan | Perbaikan |
|---|--------|-----------|
| 1 | Halaman galat bawaan Laravel | Halaman 403, 404, 419, 429, dan 500 berbahasa Indonesia, berdiri sendiri tanpa sesi atau DB, dengan jalan kembali |
| 2 | Target sentuh di bawah 44 px | Header, lonceng, menu, pewaktu, tombol tutup, tombol riwayat, dan kartu MK. Panel di HP: tombol, grup menu, isian, logo, hapus filter, dan area sentuh toggle |
| 3 | Kotak centang tanpa label dan `pre` tak terjangkau | Daftar periksa markdown menjadi ☐/☑ dengan teks pembaca layar; `pre` diberi `tabindex="0"` |
| 4 | Struktur judul | Ujian punya h1 tersembunyi "Soal N dari M"; "Lembar jawaban" menjadi h2; `#prog` menjadi `role="progressbar"` dengan nilai; h1 dokumen tersemat diturunkan menjadi h2 |
| 5 | Kursor | `cursor:pointer` untuk select, summary, label, dan kotak centang; `not-allowed` untuk yang nonaktif (situs, simulator, landing, panel) |
| 6 | Kontras label isian panel | Gelap #c4ccdb; teks pengganti nilai kosong 5,51:1 (terang) dan 6,63:1 (gelap) |
| 7 | "—" atau "–" sebagai nilai kosong | "Belum ada", "Belum diisi", "Tidak tercatat", "Tanpa rincian" |
| 8 | Warna huruf opsi A–E | Satu warna biru |
| 9 | Warna jenis soal | Kombinasi biru dan sebab-akibat ungu keabuan, 5,37–7,69:1 |
| 10 | Semua kartu bergradien biru tua | Hanya kartu MK dan kartu skor yang tetap biru |
| 11 | Pemberitahuan kontribusi berwarna hijau | Biru netral (`.info`) |
| 12 | Kartu ajakan di atas kartu MK | Dipindah ke bawah, sebelum "Batas minimum nilai"; ditambah h2 "Mata kuliah Anda" |
| 13 | Warna aksi utama tidak konsisten | Kuning di seluruh produk (lihat keputusan di atas) |
| 14 | Istilah "Afiliasi", "atribusi", "cakupan" | "Kode undangan", "Pendaftar lewat undangan", "MK yang boleh Anda susun" |
| 15 | Jumlah benar diulang tiga kali | Baris "N benar dari M soal" di kartu skor dihapus |
| 16 | Avatar panel tanpa dimensi | `aspect-ratio:1/1` |

Tambahan selama perbaikan:
- Cincin fokus menjadi biru tua di latar terang, karena kuning hanya 1,5:1 di sana.
- Widget "Simulasi terbaru" tidak lagi berpaginasi (axe `landmark-unique`).
- Tangkapan layar landing dibuat ulang.

## Bukti (pemindai yang sama, 31 layar × 4 varian)

| Metrik | Sebelum | Sesudah |
|--------|---------|---------|
| Em dash | 8 | 0 |
| Kursor salah | 40 | 0 |
| Isian tanpa label | 4 | 0 |
| Gambar tanpa dimensi | 24 | 0 |
| Lompatan judul | 8 | 0 |
| Jumlah h1 ≠ 1 | 20 | 0 |
| `lang` ≠ id | 4 | 0 |
| Pelanggaran axe | 52 | 10 |
| Target kecil (semua varian) | 120 | 68 |

- **Sisa axe (10):** `empty-table-header` pada kolom aksi bawaan Filament.
- **Sisa target kecil di HP:**
  - Tautan lompat "Langsung ke konten", tersembunyi sampai mendapat fokus.
  - "Syarat & Ketentuan" di dalam kalimat (pengecualian WCAG 2.5.8).
  - Toggle panel. Area sentuhnya 44 px lewat `::after`, sedangkan pemindai mengukur kotak elemennya.
- **Sisa target kecil di desktop:** tombol grup sidebar panel 36 px. Ukuran ini memenuhi WCAG AA (24 px) untuk pointer.
