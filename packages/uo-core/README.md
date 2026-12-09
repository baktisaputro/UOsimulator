# uo-core

Logika simulator UO **tanpa DOM dan tanpa kerangka UI**, dalam TypeScript. Satu sumber untuk:
- **simulator web** (`apps/uo-simulator`): memakai bundel IIFE `uo-core.js` (global `UOCore`, ±6 KB, ±2,8 KB gzip) yang disisipkan server ke skrip utama;
- **aplikasi NSH** nanti: impor `packages/uo-core/src/index.ts` langsung (lihat `docs/migrasi-nsh.md`).

| Modul | Isi |
|---|---|
| `scoring.ts` | `isAnswered`, `isCorrect`, `grade` (nilai sesi, rekap per modul, esai) |
| `pack.ts` | `shuffle`, `qStats` (statistik & "perlu diulang"), `poolFor`, `buildPack` (acak/rotasi/remedial/evaluasi) |
| `exam.ts` | `examFormat`, `minScore`, `MIN_UAS`, `mergeHistory` |
| `format.ts` | `formatDuration`, `answerText`, `keyText`, `LETTERS`, `CAUSE` |
| `search.ts` | `normalize`, `near`, `courseRow`, `scoreRow`, `findCourses` |
| `recap.ts` | `resultRecap` (sebelumnya, selisih, modul kuat/lemah, posisi nilai, akurasi per jenis, kebutuhan target), `reviewList` (tinjauan per tab) |
| `sync.ts` | `createSyncQueue` (antrean offline hasil + sesi aktif, coba ulang 2–30 dtk, galat permanen, konflik 409), `isPermanentError` |

Semua fungsi **murni**: bank, riwayat, waktu (`now`), dan sumber acak (`rng`) diberikan sebagai argumen. Antrean sinkron menerima penyimpanan, fungsi kirim, jam, dan pewaktu dari luar: web memakai `localStorage` dan `fetch`, aplikasi NSH memakai `Storage` dan `http`.

## Perintah

```sh
cd packages/uo-core
npm ci
npm test            # uji golden + unit (Node ≥ 22.18, TypeScript dijalankan langsung)
npm run typecheck
npm run build       # tulis apps/uo-simulator/uo-core.js (di-commit)
npm run check       # semua di atas + memastikan bundel commit mutakhir (dipakai CI)
```

## Uji golden

`test/golden/golden.json` direkam dari fungsi **lama** di `apps/uo-simulator/index.html` sebelum migrasi (`test/record-golden.mjs`), memakai 6 bank seeder (297 soal), RNG berbenih, dan jam tetap. `uo-core` harus menghasilkan keluaran yang identik.

`test/golden/fase2b.json` (Fase 2 tahap 2) direkam dengan `test/record-fase2b.mjs` dari kode lama yang sama: rekap layar hasil untuk 18 sesi golden dengan variasi riwayat, target, percobaan, dan tab tinjauan (576 kombinasi), serta jejak antrean sinkron untuk 19 skenario di `test/sync-scenarios.mjs` (offline/online, jeda berlipat, 4xx permanen, 408/429/5xx sementara, 409, sesi berakhir, balasan lambat, sesi aktif berganti saat dikirim). Jejak mencatat setiap panggilan jaringan, status, pewaktu, dan isi antrean. Perubahan perilaku yang disengaja berarti merekam ulang golden dalam PR yang sama, dengan alasan yang ditulis.

## Aturan

- Jangan memakai `document`, `window`, `localStorage`, `fetch`, atau `Date.now()` tanpa bisa diganti lewat argumen: NSH tidak punya DOM.
- Fitur logika baru untuk mahasiswa ditulis di sini dulu, baru dipakai UI.
