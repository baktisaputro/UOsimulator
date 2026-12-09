# Panduan kontributor

Versi panduan mengikuti ekstensi 0.3.0. Perubahan tiap versi ada di catatan rilis di atas.

## Mulai cepat

1. **Pasang ekstensi.** Unduh zip di halaman ini, ekstrak, lalu muat lewat `chrome://extensions` (Mode pengembang, lalu *Muat yang belum dikemas*). Langkah lengkapnya ada di bagian "Pasang ekstensi".
2. **Buka modul.** Login ke Perpustakaan Digital UT dengan akun Anda sendiri, pilih buku BMP, lalu klik **Read**.
3. **Ambil modul.** Klik ikon UT Modul Loader, pilih modul, lalu klik **Ambil**. Biarkan tab reader tetap aktif sampai selesai.
4. **Tulis soal.** Baca hasil unduhan, lalu tulis soal dengan kata-kata Anda sendiri. Setiap soal wajib punya rujukan modul, kegiatan belajar, dan halaman.
5. **Impor dan ajukan.** Di panel UO Simulator, buka **Bank Soal**, impor atau buat soal sebagai draf, lalu klik **Ajukan tinjauan**.

**Sebelum mengunggah soal, periksa:**

- [ ] Kalimat soal dan pembahasan adalah tulisan Anda sendiri, bukan salinan modul.
- [ ] Kunci jawaban benar menurut modul, dan rujukan halamannya tepat.
- [ ] Pilihan pengecoh masuk akal dan tidak ada dua jawaban benar (kecuali jenis jawaban ganda).
- [ ] Tidak ada teks modul, nama orang, atau data pribadi di soal.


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

Ganti `VERSI` dengan versi yang Anda unduh (mis. `0.3.0`).

- Windows (PowerShell): `Get-FileHash .\ut-modul-loader-VERSI.zip -Algorithm SHA256`
- macOS: `shasum -a 256 ut-modul-loader-VERSI.zip`
- Linux: `sha256sum ut-modul-loader-VERSI.zip`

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
- **Cara termudah: kirim dari ekstensi.** Buka tab **Kontribusi** di ekstensi, klik **Sambungkan akun UO Simulator** (sekali saja), lalu klik **Sambungkan ekstensi ke akun saya** di halaman yang terbuka. Setelah tersambung, pilih mata kuliah, pilih atau jatuhkan berkas soal (atau tempel isinya), centang **Langsung ajukan tinjauan** bila soal sudah lengkap, lalu klik **Kirim soal**. Ekstensi menampilkan soal mana yang masuk, dilewati, atau ditolak beserta alasannya. Yang dikirim hanya soal, tidak pernah teks modul.
- Cara lain di panel: **Bank soal → Soal baru** (isi form, tanpa JSON) atau **Bank soal → Impor JSON**. Soal masuk sebagai draf, lalu klik **Ajukan tinjauan**.
- Anda hanya bisa mengimpor soal untuk mata kuliah yang disetujui untuk Anda.

Contoh berkas soal (satu soal pilihan ganda). Bila dikirim dari ekstensi, `code` dan `name` boleh dihapus (mata kuliah dipilih di ekstensi), dan `id` boleh dikosongkan agar dibuat otomatis:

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

Format: **gejala**, lalu penyebab yang paling mungkin, lalu langkahnya.

- **Progres berhenti atau reader tidak terbaca.**
  Penyebab: tab reader dipindah, sesi login UT berakhir, atau halaman belum termuat penuh.
  Langkah: muat ulang tab reader, pastikan masih login, buka lagi bukunya, lalu ulangi. Jangan pindah tab selama proses.
- **Popup menampilkan "Muat ulang halaman sekali".**
  Penyebab: tab dibuka sebelum ekstensi terpasang atau diperbarui.
  Langkah: klik **Muat ulang tab** di popup.
- **Daftar modul kosong.**
  Penyebab: daftar isi reader belum termuat.
  Langkah: buka panel **Chapters** di reader sekali, lalu klik ikon ekstensi lagi.
- **Banner merah "Versi ini ditarik" atau banner "Versi baru tersedia".**
  Penyebab: ada perbaikan penting atau versi baru.
  Langkah: unduh zip terbaru di halaman ini, ekstrak dan timpa folder lama, lalu klik muat ulang (↻) pada kartu ekstensi di `chrome://extensions`.
- **Impor soal ditolak.**
  Penyebab: kode MK belum disetujui untuk Anda, atau berkas JSON tidak sesuai contoh.
  Langkah: baca pesan galatnya. Ajukan *Tambah MK* di halaman Kontribusi bila MK itu belum termasuk MK yang boleh Anda susun.
- **Lapor ke admin.**
  Sertakan versi ekstensi (tombol **Salin info versi** di tab Bantuan), versi Chrome, dan langkah yang Anda lakukan. Jangan kirim teks modul atau tangkapan layar halaman modul.
