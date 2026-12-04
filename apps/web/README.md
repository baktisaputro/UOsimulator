# apps/web — UO Platform (Laravel)

Aplikasi server untuk UO Simulator: akun mahasiswa, pilihan mata kuliah, bank soal & riwayat di database, dan panel penyusun soal (Filament) di `/admin`.

- **Stack:** Laravel 12, Filament 5, MariaDB/MySQL, PHP ≥ 8.3 (hosting: cPanel, PHP 8.4).
- **Simulator:** halaman `/` menyajikan `apps/uo-simulator/index.html` (disalin ke `resources/simulator/` saat build) dalam *mode server* lewat `window.UO_API`.
- **Batasan PRD §5:** tidak ada kredensial UT, tidak ada teks BMP mentah — hanya soal (karya turunan).

## Peran

| Peran | Bisa |
|---|---|
| `mahasiswa` | daftar sendiri di `/daftar`, pilih MK, simulasi, riwayat lintas perangkat |
| `penyusun` | `/admin`: buat & ubah soal draf, ajukan tinjauan, impor JSON (soal baru → draf) |
| `admin` | semua di atas + terbitkan/kembalikan soal, kelola MK, modul, pengguna |

Atur peran: `php artisan uo:role email@contoh.id admin` (akun harus sudah mendaftar).

## Dev lokal (Docker)

```bash
docker compose -f docker-compose.dev.yml up -d        # http://localhost:8188
docker compose -f docker-compose.dev.yml exec app php artisan migrate
docker compose -f docker-compose.dev.yml exec app php artisan uo:import-banks
docker compose -f docker-compose.dev.yml exec app php artisan test
```

## Deploy ke cPanel (tanpa SSH)

Hosting tidak memberi SSH; admin hosting mengizinkan deploy lewat cron. Kredensial ada di `~/.config/uosim/deploy.env` di mesin deploy (bukan di repo).

```bash
deploy/cpanel-deploy.sh setup     # sekali: database + subdomain
deploy/cpanel-deploy.sh           # build zip, unggah via API cPanel, cron sekali-jalan memasang & migrate
deploy/cpanel-deploy.sh role email@contoh.id admin
```

`deploy/remote-run.sh` (dijalankan cron di hosting) mempertahankan `.env` dan `storage/`, menjalankan migrasi, dan hanya mengimpor bank soal awal pada instalasi pertama. Cron dihapus otomatis setelah selesai; log ada di `~/uosim-deploy/run-<rev>.log` di hosting.
