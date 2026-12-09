/** Rekap layar hasil: angka dan daftar yang ditampilkan setelah simulasi, tanpa HTML. PRD §4.12 A8–A9. */
import type { Answer, ModTally, Question, Result } from './types.ts';
import { isAnswered, isCorrect } from './scoring.ts';

/** Posisi nilai: ok = di atas target, mid = lewat batas minimum, low = di bawah batas minimum. */
export type ScoreLevel = 'ok' | 'mid' | 'low';
export type ReviewTab = 'semua' | 'salah' | 'kosong' | 'benar';

export interface Recap {
  /** Simulasi sebelumnya untuk MK yang sama (null bila percobaan atau belum ada). */
  prev: Result | null;
  /** Selisih nilai dari simulasi sebelumnya, dibulatkan 1 desimal. */
  delta: number | null;
  /** Penguasaan per modul, urut nomor modul. */
  mods: [string, ModTally][];
  /** Modul dengan penguasaan di bawah 60%. */
  weak: string[];
  /** Dua modul terkuat (minimal 60%), dari yang tertinggi. */
  strong: [string, ModTally][];
  essayGot: number;
  essayMax: number;
  /** Sampai 10 simulasi terakhir MK ini, dari yang terlama (untuk grafik perkembangan). */
  trend: Result[];
  target: number;
  min: number;
  level: ScoreLevel;
  /** Akurasi per jenis soal (tanpa esai), urut kemunculan. */
  byType: Record<string, ModTally>;
  /** Perkiraan jawaban benar tambahan untuk mencapai target (minimal 1). */
  need: number;
}

export interface RecapInput {
  /** Riwayat pengguna, terbaru dulu. */
  history: Result[];
  question: (id: string) => Question | undefined;
  /** Target nilai pribadi (bawaan 60). */
  target: number;
  /** Batas minimum nilai MK. */
  min: number;
}

export function resultRecap(h: Result, o: RecapInput): Recap {
  const prev = h.trial ? null : o.history.filter((x) => x.code === h.code && x.at < h.at)[0] || null;
  const mods = Object.entries(h.byMod).sort((a, b) => (a[0] as any) - (b[0] as any));
  const weak = mods.filter(([, v]) => v.t && v.c / v.t < 0.6).map(([m]) => m);
  const es = h.essays || [];
  const essayGot = es.reduce((a, e) => a + e.got, 0), essayMax = es.reduce((a, e) => a + e.max, 0);
  const trend = o.history.filter((x) => x.code === h.code).slice(0, 10).reverse();
  const T = o.target, M = o.min;
  const level: ScoreLevel = h.score >= T ? 'ok' : h.score >= M ? 'mid' : 'low';
  const byType: Record<string, ModTally> = {};
  (h.qids || []).forEach((id) => {
    const q = o.question(id); if (!q || q.type === 'essay') return;
    const a = (h.answers || {})[id];
    const r = (byType[q.type] = byType[q.type] || { c: 0, t: 0 }); r.t++; if (isCorrect(q, a)) r.c++;
  });
  const strong = mods.filter(([, v]) => v.t && v.c / v.t >= 0.6).sort((a, b) => b[1].c / b[1].t - a[1].c / a[1].t).slice(0, 2);
  const delta = prev ? Math.round((h.score - prev.score) * 10) / 10 : null;
  const need = Math.max(1, Math.ceil((T / 100) * h.total) - h.correct);
  return { prev, delta, mods, weak, strong, essayGot, essayMax, trend, target: T, min: M, level, byType, need };
}

export interface ReviewItem { i: number; q: Question; a: Answer }

/** Daftar tinjauan soal objektif sesuai tab (semua, salah, kosong, benar). `i` = nomor urut di sesi. */
export function reviewList(h: Result, question: (id: string) => Question | undefined, tab: ReviewTab | string): ReviewItem[] {
  return (h.qids || [])
    .map((id, i) => ({ i, q: question(id) as Question, a: (h.answers || {})[id] }))
    .filter((r) => r.q && r.q.type !== 'essay')
    .filter((r) => {
      const ok = isCorrect(r.q, r.a), an = isAnswered(r.q, r.a);
      return tab === 'semua' || (tab === 'salah' && an && !ok) || (tab === 'kosong' && !an) || (tab === 'benar' && ok);
    });
}
