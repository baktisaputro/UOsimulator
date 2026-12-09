import type { Answer, Bank, Question, Result, Session } from './types.ts';

/** Soal dianggap terjawab bila ada isinya (jawaban ganda ≥ 1, analisis ≥ 1 butir, esai tidak kosong). */
export function isAnswered(q: Question, a: Answer): boolean {
  if (a == null) return false;
  if (q.type === 'multiple') return a.length > 0;
  if (q.type === 'analysis') return a.some((x: unknown) => x != null);
  if (q.type === 'essay') return a.trim().length > 0;
  return true;
}

/** Benar/salah per soal. Esai: null (dinilai sendiri lewat rubrik). */
export function isCorrect(q: Question, a: Answer): boolean | null {
  if (!isAnswered(q, a)) return false;
  if (q.type === 'multiple') {
    const x = [...a].sort().join();
    const y = [...q.ans].sort().join();
    return x === y;
  }
  if (q.type === 'analysis') return q.ans.every((v: unknown, i: number) => a[i] === v);
  if (q.type === 'essay') return null;
  return a === q.ans;
}

/** Nilai satu sesi: benar/salah/kosong, skor (0–100, 1 desimal), rekap per modul, soal salah, rubrik esai. */
export function grade(s: Session, bank: Bank, now: number = Date.now()): Result {
  const byId = new Map(bank.questions.map((q) => [q.id, q]));
  let c = 0, w = 0, b = 0;
  const byMod: Result['byMod'] = {};
  const wrongIds: string[] = [];
  const essays: Result['essays'] = [];
  for (const id of s.qids) {
    const q = byId.get(id)!;
    const a = s.answers[id];
    if (q.type === 'essay') {
      const sc = s.essay[id] || [];
      essays.push({ id, got: sc.filter(Boolean).length, max: q.rubric!.length, answered: isAnswered(q, a) });
      continue;
    }
    const m = (byMod[q.mod] = byMod[q.mod] || { c: 0, t: 0 });
    m.t++;
    if (!isAnswered(q, a)) { b++; wrongIds.push(id); }
    else if (isCorrect(q, a)) { c++; m.c++; }
    else { w++; wrongIds.push(id); }
  }
  const tot = c + w + b;
  return {
    id: 'h' + now, sid: s.id, code: s.code, name: bank.name, mode: s.mode, at: now,
    total: tot, correct: c, wrong: w, blank: b,
    score: tot ? Math.round((c / tot) * 1000) / 10 : 0,
    byMod, wrongIds, essays, durationSec: Math.round((now - s.startedAt) / 1000),
  };
}
