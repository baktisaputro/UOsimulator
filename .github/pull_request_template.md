## Ringkasan

<!-- Apa yang berubah dan mengapa. Sebut bagian PRD yang dirujuk (mis. §4.9 A). -->

## Tes

<!-- Feature test, tes simulator, e2e, uji di HP/jaringan lambat bila mengubah UI. -->

## Daftar periksa UX (PRD §4.11, §4.12) — wajib bila mengubah UI

- [ ] Sapaan **"Anda"**, bahasa Indonesia baku yang sopan, kalimat pendek (tanpa "kamu", gaul, atau emoji).
- [ ] Semua istilah ada di **glosarium** PRD §4.11 D; tidak ada istilah dari kolom "Jangan dipakai". Istilah baru sudah ditambahkan ke glosarium.
- [ ] **Warna sesuai arti**: hijau = benar/berhasil, merah = salah/kritis, kuning = waspada, biru = aksi/informasi, abu-abu = nonaktif. Warna kategori tidak memakai warna makna.
- [ ] **Tidak ada informasi yang hanya lewat warna**; selalu ada teks atau ikon.
- [ ] Kontras teks ≥ 4,5:1 dan komponen ≥ 3:1, di mode terang dan gelap.
- [ ] Target sentuh utama ≥ 44 px di HP; aksi merusak berwarna merah, dijauhkan dari aksi utama, dan berkonfirmasi.
- [ ] Ada keadaan memuat, berhasil, dan gagal; pesan galat menjelaskan apa yang terjadi dan langkah berikutnya, tanpa kode teknis.
- [ ] Halaman admin baru punya penjelas satu kalimat di bawah judul; keadaan kosong menjelaskan langkah berikutnya.
- [ ] Tidak ada banner atau modal yang muncul selama ujian berjalan.
- [ ] Diuji di HP (viewport ±375 px) dengan jaringan lambat.
- [ ] Pemeriksaan **Pagar mutu** (CI) lolos; tangkapan layar di artefak `tangkapan-layar-ui` sudah ditinjau.
- [ ] Ikon memakai set Lucide (`ic()` di simulator) atau Heroicons bawaan Filament di admin, selalu disertai teks.
