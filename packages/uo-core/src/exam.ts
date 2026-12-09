import type { Bank, Course, Result } from './types.ts';

/** Batas minimum UAS bawaan (persen benar) bila MK tidak menetapkan sendiri. */
export const MIN_UAS = 30;

/** Format ujian satu MK: jumlah soal (≤ soal objektif yang ada), target, menit, kalkulator. */
export function examFormat(course: Course | undefined, bank: Bank | undefined): { n: number; target: number; minutes: number; calc: boolean } {
  const c: Course = course || ({} as Course);
  const B: Partial<Bank> = bank || {};
  const Sm = c.sum || {};
  const e = B.exam || Sm.exam || {};
  const obj = (B.questions ? B.questions.filter((q) => q.type !== 'essay').length : Sm.obj) || 50;
  const n = e.n || c.n || 50;
  return { n: Math.min(n, obj), target: n, minutes: e.minutes || c.minutes || 60, calc: !!(e.calc || c.calc) };
}

/** Batas minimum nilai MK: dari bank atau ringkasan server; bila tidak ada, MIN_UAS. */
export function minScore(bank: { minScore?: number | null } | null | undefined): number {
  const b = bank;
  return b && Number.isFinite(+(b.minScore as number)) && b.minScore !== null ? +(b.minScore as number) : MIN_UAS;
}

/** Gabungkan dua riwayat (mis. lokal + server) per id, terbaru dulu. */
export function mergeHistory<T extends Pick<Result, 'id' | 'at'>>(a: readonly T[], b: readonly T[]): T[] {
  const m = new Map<string, T>();
  for (const h of [...a, ...b]) m.set(h.id, h);
  return [...m.values()].sort((x, y) => y.at - x.at);
}
