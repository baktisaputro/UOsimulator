# Panduan kontributor

## 1. Prasyarat

- **Chrome versi desktop** (Windows, macOS, Linux, atau ChromeOS). Ekstensi tidak bisa dipakai di HP.
- **Akun UT aktif** yang bisa membuka Perpustakaan Digital UT.
- **Akses ke modul** mata kuliah yang akan Anda kontribusikan.

## 2. Pasang ekstensi

1. Unduh zip dari halaman ini, lalu **ekstrak** ke folder yang tidak akan Anda hapus, mis. `Dokumen/ut-modul-loader`.
2. Buka `chrome://extensions` di Chrome.
3. Aktifkan **Mode pengembang** (sakelar di kanan atas).
4. Klik **Muat yang belum dikemas** (*Load unpacked*), lalu pilih folder hasil ekstrak (folder yang berisi `manifest.json`).
5. Klik ikon puzzle di toolbar, lalu **sematkan** (pin) UT Modul Loader.

**Memeriksa checksum (opsional, disarankan).** Bandingkan hasil perintah ini dengan SHA-256 di halaman unduhan:

- Windows (PowerShell): `Get-FileHash .\ut-modul-loader-0.2.0.zip -Algorithm SHA256`
- macOS: `shasum -a 256 ut-modul-loader-0.2.0.zip`
- Linux: `sha256sum ut-modul-loader-0.2.0.zip`

**Memperbarui ke versi baru.** Unduh zip terbaru, ekstrak dan **timpa** isi folder lama, lalu klik tombol muat ulang (↻) pada kartu ekstensi di `chrome://extensions`. Bila ada versi yang **ditarik**, segera perbarui.

## 3. Pakai ekstensi

1. Login ke Perpustakaan Digital UT di Chrome Anda sendiri.
2. Buka buku BMP mata kuliah di reader.
3. Klik ikon UT Modul Loader, lalu pilih modul yang ingin dibaca.
4. Tunggu sampai progres selesai. Jangan tutup tab reader selama proses.
5. **Ekspor ke Markdown.** Berkas tersimpan di komputer Anda saja.

## 4. Susun soal

- Gunakan teks modul **hanya sebagai bahan**. Tulis soal, pilihan, dan pembahasan dengan kata-kata Anda sendiri. Jangan menyalin kalimat modul.
- Setiap soal wajib punya rujukan, mis. `"src": "Modul 2 KB 1 (hlm. 2.14)"`.
- Unggah lewat **Panel → Bank soal → Impor JSON**. Soal masuk sebagai draf, lalu klik **Ajukan tinjauan**. Anda juga bisa menyusun soal langsung lewat **Soal baru**.
- Anda hanya bisa mengimpor soal untuk mata kuliah yang disetujui untuk Anda.

Contoh berkas impor (satu soal pilihan ganda):

```json
{
  "code": "EKMA4483",
  "name": "e-Bisnis",
  "questions": [
    {
      "id": "EKMA4483-101",
      "type": "single",
      "mod": 2, "kb": 1, "topic": "Model bisnis",
      "diff": 2,
      "q": "Pertanyaan yang Anda tulis sendiri ...",
      "opts": ["Pilihan A", "Pilihan B", "Pilihan C", "Pilihan D", "Pilihan E"],
      "ans": 0,
      "exp": "Pembahasan dengan kata-kata Anda sendiri.",
      "src": "Modul 2 KB 1 (hlm. 2.14)"
    }
  ]
}
```

Jenis soal lain memakai kolom yang sama dengan form **Soal baru**: `multiple` (`ans` berupa daftar indeks), `combo` (`stmts` + kunci kombinasi di `ans`), `cause` (`stmt` + `reason`), `analysis` (`stmts` benar/salah), dan `essay` (`model` + `rubric`). Cara termudah melihat bentuk tepatnya: buat satu soal lewat form, lalu bandingkan.

**Yang diperiksa otomatis (validator):** teks soal ada, jumlah pilihan sesuai jenis, kunci jawaban menunjuk pilihan yang ada, dan pembahasan terisi. Soal yang belum valid diberi tanda dan tidak bisa diterbitkan.

**Yang diperiksa peninjau:** soal benar menurut modul, rujukan halaman tepat, kalimat bukan salinan modul, dan pilihan pengecoh masuk akal.

## 5. Aturan singkat

- Jangan membagikan hasil ekspor atau teks modul kepada siapa pun, dan jangan mengunggahnya ke UO Simulator.
- Jangan memakai sesi atau akun UT orang lain.
- Jangan mengakali pembatasan reader.
- Jangan membagikan zip ekstensi kepada orang yang bukan kontributor.

## 6. Pemecahan masalah

- **Reader tidak terbaca / progres berhenti.** Muat ulang tab reader, pastikan Anda masih login, lalu ulangi. Jangan pindah tab selama proses.
- **Ekstensi versi lama.** Lihat nomor versi di `chrome://extensions` dan bandingkan dengan versi terbaru di halaman ini.
- **Halaman tidak termuat atau impor ditolak.** Baca pesan galatnya: biasanya kode MK belum disetujui untuk Anda atau berkas JSON tidak sesuai contoh.
- **Lapor ke admin.** Sertakan versi ekstensi, browser, dan langkah yang Anda lakukan. Jangan kirim teks modul atau tangkapan layar halaman modul.
