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

Semua fungsi **murni**: bank, riwayat, waktu (`now`), dan sumber acak (`rng`) diberikan sebagai argumen.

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

`test/golden/golden.json` direkam dari fungsi **lama** di `apps/uo-simulator/index.html` sebelum migrasi (`test/record-golden.mjs`), memakai 6 bank seeder (297 soal), RNG berbenih, dan jam tetap. `uo-core` harus menghasilkan keluaran yang identik. Perubahan perilaku yang disengaja berarti merekam ulang golden dalam PR yang sama, dengan alasan yang ditulis.

## Aturan

- Jangan memakai `document`, `window`, `localStorage`, `fetch`, atau `Date.now()` tanpa bisa diganti lewat argumen: NSH tidak punya DOM.
- Fitur logika baru untuk mahasiswa ditulis di sini dulu, baru dipakai UI.
