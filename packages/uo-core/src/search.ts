/** Pencarian MK di beranda: normalisasi teks, toleran salah ketik 1 huruf, skor per kata. */

/** Huruf kecil, tanpa diakritik dan tanda baca, spasi tunggal. */
export function normalize(t: unknown): string {
  return String(t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9 ]+/g, ' ').replace(/\s+/g, ' ').trim();
}

/** Jarak edit ≤ 1. */
export function near(a: string, b: string): boolean {
  if (a === b) return true;
  const la = a.length, lb = b.length;
  if (Math.abs(la - lb) > 1) return false;
  let i = 0, j = 0, d = 0;
  while (i < la && j < lb) {
    if (a[i] === b[j]) { i++; j++; continue; }
    if (++d > 1) return false;
    if (la > lb) i++; else if (lb > la) j++; else { i++; j++; }
  }
  return d + (la - i) + (lb - j) <= 1;
}

export interface CourseRow {
  code: string; name: string; ready: boolean; n: number; minutes: number; progs: number[]; at: number;
  k: string; nn: string; w: string[];
}

/** Baris indeks MK ringkas dari server: [kode, nama, siap, n, menit, prodi[], diubah]. */
export function courseRow(r: [string, string, number | boolean, number, number, number[]?, number?]): CourseRow {
  return { code: r[0], name: r[1], ready: !!r[2], n: r[3], minutes: r[4], progs: r[5] || [], at: r[6] || 0, k: r[0].toLowerCase(), nn: normalize(r[1]), w: normalize(r[1]).split(' ') };
}

/** Skor kecocokan; 0 = tidak cocok. t harus sudah dinormalisasi. */
export function scoreRow(r: CourseRow, t: string): number {
  const tc = t.replace(/ /g, '');
  if (r.k === tc) return 100;
  if (r.k.startsWith(tc)) return 90;
  let sc = 0;
  for (const w of t.split(' ')) {
    if (r.k.includes(w)) { sc += 4; continue; }
    if (r.w.some((x) => x.startsWith(w))) { sc += 3; continue; }
    if (r.nn.includes(w)) { sc += 2; continue; }
    if (w.length >= 4 && r.w.some((x) => near(x, w) || near(x.slice(0, w.length), w))) { sc += 1; continue; }
    return 0;
  }
  return sc;
}

/** Cari MK: skor tertinggi, yang siap dulu, lalu kode. */
export function findCourses(rows: readonly CourseRow[], query: string): CourseRow[] {
  const t = normalize(query);
  if (!t) return [];
  return rows.map((r) => [scoreRow(r, t), r] as const).filter((x) => x[0] > 0)
    .sort((a, b) => b[0] - a[0] || Number(b[1].ready) - Number(a[1].ready) || a[1].code.localeCompare(b[1].code)).map((x) => x[1]);
}
