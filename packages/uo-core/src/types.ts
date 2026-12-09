/** Tipe data simulator. Bentuknya sama dengan bank JSON dan riwayat yang dipakai web dan server. */
export type QuestionType = 'single' | 'multiple' | 'combo' | 'cause' | 'analysis' | 'essay';

export interface Question {
  id: string;
  type: QuestionType;
  mod: number;
  kb?: number;
  diff?: number;
  topic?: string;
  src?: string;
  q?: string;
  stmt?: string;
  reason?: string;
  stmts?: string[];
  opts?: string[];
  comboOpts?: string[];
  ans?: any;
  exp?: string;
  model?: string;
  rubric?: string[];
}

export interface Bank {
  code: string;
  name: string;
  modules: Record<string, string>;
  questions: Question[];
  exam?: { n?: number; minutes?: number; calc?: boolean };
  minScore?: number | null;
}

/** Ringkasan MK dari server (tamu / sebelum bank diunduh). */
export interface CourseSummary {
  obj?: number;
  exam?: { n?: number; minutes?: number; calc?: boolean };
  minScore?: number | null;
}

export interface Course {
  code: string;
  name?: string;
  n?: number;
  minutes?: number;
  calc?: boolean;
  sum?: CourseSummary | null;
}

/** Jawaban per soal: indeks, daftar indeks, daftar benar/salah, atau teks esai. */
export type Answer = any;

export interface Session {
  id: string;
  code: string;
  mode: string;
  qids: string[];
  order?: Record<string, number[]>;
  answers: Record<string, Answer>;
  essay: Record<string, boolean[]>;
  startedAt: number;
}

export interface ModTally { c: number; t: number }

export interface Result {
  id: string;
  sid: string;
  code: string;
  name: string;
  mode: string;
  at: number;
  total: number;
  correct: number;
  wrong: number;
  blank: number;
  score: number;
  byMod: Record<string, ModTally>;
  wrongIds: string[];
  essays: { id: string; got: number; max: number; answered: boolean }[];
  durationSec: number;
  qids?: string[];
  [k: string]: any;
}

export interface PackConfig {
  mode: 'ujian' | 'belajar' | 'evaluasi' | string;
  n: number;
  diff: string;
  src: 'acak' | 'rotasi' | 'remedial' | string;
  mods: number[];
}

/** Sumber angka acak [0, 1). Bawaan: Math.random. Uji memakai RNG berbenih agar hasil bisa diulang. */
export type Rng = () => number;
