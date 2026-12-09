import type { Bank, PackConfig, Question, Result, Rng } from './types.ts';

/** Fisher–Yates; urutan pemanggilan rng sama dengan versi web lama (uji golden). */
export function shuffle<T>(arr: readonly T[], rng: Rng = Math.random): T[] {
  const a = [...arr];
  for (let i = a.length - 1; i > 0; i--) {
    const j = Math.floor(rng() * (i + 1));
    [a[i], a[j]] = [a[j], a[i]];
  }
  return a;
}

export interface QuestionStats {
  seen: Record<string, number>;
  wrong: Record<string, number>;
  /** "Perlu diulang": soal objektif yang terakhir kali salah/kosong. */
  review: string[];
  objTotal: number;
  seenCount: number;
  sessions: number;
}

/** Statistik per soal dari riwayat satu MK (riwayat boleh berisi MK lain; disaring di sini). */
export function qStats(bank: Bank, history: readonly Result[]): QuestionStats {
  const byId = new Map(bank.questions.map((q) => [q.id, q]));
  const seen: Record<string, number> = {}, wrong: Record<string, number> = {}, last: Record<string, boolean> = {};
  const hist = history.filter((h) => h.code === bank.code).slice().sort((a, b) => a.at - b.at);
  for (const h of hist) {
    const w = new Set(h.wrongIds || []);
    for (const id of new Set([...(h.qids || []), ...w])) {
      const q = byId.get(id);
      if (!q || q.type === 'essay') continue;
      seen[id] = (seen[id] || 0) + 1;
      if (w.has(id)) { wrong[id] = (wrong[id] || 0) + 1; last[id] = false; } else last[id] = true;
    }
  }
  const obj = bank.questions.filter((q) => q.type !== 'essay');
  return {
    seen, wrong,
    review: obj.filter((q) => last[q.id] === false).map((q) => q.id),
    objTotal: obj.length,
    seenCount: obj.filter((q) => seen[q.id]).length,
    sessions: hist.length,
  };
}

/** Kumpulan soal yang memenuhi pilihan modul, mode, kesulitan, dan sumber (remedial). */
export function poolFor(bank: Bank, cfg: PackConfig, stats: QuestionStats): Question[] {
  let p = bank.questions.filter((q) => cfg.mods.includes(q.mod) && (cfg.mode === 'belajar' || q.type !== 'essay') && (cfg.diff === '0' || q.diff === +cfg.diff));
  if (cfg.src === 'remedial' && cfg.mode !== 'evaluasi') {
    const r = new Set(stats.review);
    p = p.filter((q) => r.has(q.id));
  }
  return p;
}

/**
 * Paket soal satu sesi. Evaluasi/remedial: utamakan soal yang sering salah dan modul lemah; rotasi: yang jarang muncul;
 * lainnya acak. Hasil diurutkan per modul & KB; pilihan jawaban diacak per soal.
 */
export function buildPack(bank: Bank, history: readonly Result[], cfg: PackConfig, rng: Rng = Math.random): { picked: Question[]; order: Record<string, number[]> } {
  const st = qStats(bank, history);
  const pool = poolFor(bank, cfg, st);
  const hist = history.filter((h) => h.code === bank.code);
  const modRate: Record<string, { c: number; t: number }> = {};
  hist.forEach((h) => Object.entries(h.byMod).forEach(([m, v]) => { const r = (modRate[m] = modRate[m] || { c: 0, t: 0 }); r.c += v.c; r.t += v.t; }));
  const weak = (m: number) => { const r = modRate[m]; return r && r.t ? 1 - r.c / r.t : 0.5; };
  const wrongCount = st.wrong, seen = st.seen;
  let picked: Question[];
  if (cfg.mode === 'evaluasi' || cfg.src === 'remedial') {
    picked = shuffle(pool, rng).sort((a, b) => ((wrongCount[b.id] || 0) * 2 + weak(b.mod)) - ((wrongCount[a.id] || 0) * 2 + weak(a.mod)));
  } else if (cfg.src === 'rotasi') {
    picked = shuffle(pool, rng).sort((a, b) => (seen[a.id] || 0) - (seen[b.id] || 0));
  } else picked = shuffle(pool, rng);
  picked = picked.slice(0, cfg.n);
  picked.sort((a, b) => a.mod - b.mod || (a.kb as number) - (b.kb as number));
  const order: Record<string, number[]> = {};
  for (const q of picked) if (q.type === 'single' || q.type === 'multiple') order[q.id] = shuffle(q.opts!.map((_, i) => i), rng);
  return { picked, order };
}
