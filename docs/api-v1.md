# API v1 untuk aplikasi

Dasar: `https://uo.glogor.com/api/v1`. Dipakai aplikasi (NSH, lihat `docs/migrasi-nsh.md`). Simulator web tetap memakai `/api/*` dengan sesi cookie. Kedua jalur memanggil controller yang sama, jadi **bentuk respons data simulator identik**.

## Aturan umum
- **Selalu JSON.** Galat validasi menghasilkan `422` dengan `{message, errors:{kolom:[pesan]}}`.
- **Tanpa sesi, cookie, dan CSRF.** Autentikasi memakai `Authorization: Bearer uoa_…`.
- **Satu token untuk satu perangkat.** Token membawa pengenal perangkatnya sendiri, setara cookie `uo_dev` di web, sehingga sesi latihan berjalan per perangkat (PRD §4.9 A).
- **Token mati bila:**
  - pengguna memanggil `POST /keluar`;
  - perangkatnya dikeluarkan dari **Profil > Perangkat** di web;
  - sudah lewat 90 hari;
  - **kata sandi akun diganti** (PRD §4.9 E).

  Di semua kasus itu, respons berikutnya adalah `401 {"error":"token"}`. Aplikasi harus kembali ke layar masuk.
- **Batas token:** maksimal 10 token aktif per akun. Token yang paling lama dicabut otomatis.
- **Server hanya menyimpan hash SHA-256 token.** Token mentah dikirim sekali saja, jadi simpan di Keychain/Keystore.
- **Batas laju per menit** seperti tercantum di tabel. Bila terlampaui, server membalas `429` dengan header `Retry-After`.

## Akun
| Metode | Jalur | Isi | Hasil |
|---|---|---|---|
| POST | `/masuk` | `email`, `password`, `device` (nama perangkat, opsional, ≤80) | `200 {token, expires_at, user}` · `422 {error:"kredensial"}` · `403 {error:"mfa"}` (akun panel ber-2FA, harus lewat web) |
| POST | `/daftar` | `name`, `email`, `password`, `password_confirmation`, `accept_tos`, `ref`?, `mk`?, `device`? | `201 {token, expires_at, user, note}` (aturan validasi sama dengan `/daftar` web) |
| POST | `/keluar` | – | `204`, token ini dicabut |
| GET | `/saya` | – | `{user:{id,name,email,role,program_id,semester,email_verified}}` |
| GET | `/perangkat` | – | `{devices:[{id,label,current,last_used_at,created_at}]}` |
| DELETE | `/perangkat/{id}` | – | `204` |
| GET | `/mata-kuliah` | – | `{programReady, courses:[{id,code,name,group,semester,ready}], mine:[id]}` |
| PUT | `/mata-kuliah` | `courses:[id]` | sama dengan GET (MK nonaktif atau tidak dikenal diabaikan) |

## Data simulator (identik dengan `/api/*` web)
| Metode | Jalur | Batas/menit |
|---|---|---|
| GET | `/bootstrap` | 60 |
| GET | `/bank/{code}` (403 bila MK tidak diikuti) | 120 |
| GET | `/attempts/{id}` · POST `/attempts` `{h}` | 120 · 60 |
| POST | `/kemudahan` | 20 |
| PUT/DELETE | `/active` · DELETE `/active/{id}` · POST `/active/{id}/ambil` | 240 · 60 · 30 |
| PUT | `/favorit/{code}` | 60 |
| GET | `/pemberitahuan` · POST `/pemberitahuan/baca-semua` · POST `/pemberitahuan/{id}/baca` · DELETE `/pemberitahuan/{id}` | 60 · 30 · 120 · 60 |

## Belum ada di v1
Profil (prodi/semester), pengaturan pemberitahuan, undangan, dan ganti kata sandi masih lewat situs web. Fitur ini ditambahkan saat dibutuhkan layar aplikasi (Fase 4). Perubahan yang merusak kompatibilitas tidak dilakukan di v1, melainkan di `/api/v2`.

## Sebelum aplikasi dirilis
S&K §4 baru menjelaskan pengenal perangkat untuk browser (cookie). Sebelum aplikasi dirilis, tambahkan kalimat untuk aplikasi: token per perangkat, nama perangkat yang dikirim aplikasi, dan cara mengeluarkannya di Profil > Perangkat. Naikkan juga `kontributor.tos_version` agar pengguna diberi tahu.
