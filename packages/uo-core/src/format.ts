import type { Answer, Question } from './types.ts';
import { isAnswered } from './scoring.ts';

export const LETTERS = 'ABCDEFGHIJ';

export const CAUSE: readonly string[] = ['Pernyataan benar, alasan benar, keduanya berhubungan sebab-akibat','Pernyataan benar, alasan benar, tetapi tidak berhubungan sebab-akibat','Pernyataan benar, alasan salah','Pernyataan salah, alasan benar','Pernyataan dan alasan keduanya salah'];

/** Sisa waktu mm:ss atau h:mm:ss (dibulatkan ke atas per detik, tidak negatif). */
export function formatDuration(ms: number): string {
  const t = Math.max(0, Math.ceil(ms / 1000));
  const h = Math.floor(t / 3600), m = Math.floor((t % 3600) / 60), s = t % 60;
  return (h ? h + ':' : '') + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
}

/** Teks jawaban mahasiswa untuk pembahasan; huruf mengikuti urutan pilihan yang ia lihat (order). */
export function answerText(q: Question, a: Answer, order?: number[]): string {
  if (!isAnswered(q, a)) return 'Tidak dijawab';
  const letter = (i: number) => {
    if (q.type === 'single' || q.type === 'multiple') {
      const k = (order || q.opts!.map((_, j) => j)).indexOf(i);
      return LETTERS[k] + '. ' + q.opts![i];
    }
    const list = q.type === 'combo' ? q.comboOpts! : CAUSE;
    return LETTERS[i] + '. ' + list[i];
  };
  if (q.type === 'multiple') return a.map(letter).join('; ');
  if (q.type === 'analysis') return a.map((v: boolean | null, i: number) => `${i + 1}=${v == null ? '–' : v ? 'B' : 'S'}`).join(', ');
  if (q.type === 'essay') return a;
  return letter(a);
}

/** Teks kunci jawaban (bukan untuk esai). */
export function keyText(q: Question, order?: number[]): string {
  if (q.type === 'multiple' || q.type === 'single') {
    const arr: number[] = q.type === 'multiple' ? q.ans : [q.ans];
    const o = order || q.opts!.map((_, j) => j);
    return arr.map((i) => LETTERS[o.indexOf(i)] + '. ' + q.opts![i]).join('; ');
  }
  if (q.type === 'analysis') return q.ans.map((v: boolean, i: number) => `${i + 1}=${v ? 'B' : 'S'}`).join(', ');
  const list = q.type === 'combo' ? q.comboOpts! : CAUSE;
  return LETTERS[q.ans] + '. ' + list[q.ans];
}
