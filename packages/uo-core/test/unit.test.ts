// Uji unit untuk perilaku yang tidak tercakup golden (kasus tepi dan kontrak fungsi murni).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import * as C from '../src/index.ts';

const bank: C.Bank = {
  code: 'UJI1', name: 'Uji', modules: { 1: 'M1', 2: 'M2' }, exam: { n: 3, minutes: 30 },
  questions: [
    { id: 'a', type: 'single', mod: 1, kb: 1, diff: 1, q: '?', opts: ['x', 'y', 'z'], ans: 1 },
    { id: 'b', type: 'multiple', mod: 1, kb: 2, diff: 2, q: '?', opts: ['x', 'y', 'z'], ans: [0, 2] },
    { id: 'c', type: 'analysis', mod: 2, kb: 1, diff: 1, stmts: ['p', 'q'], ans: [true, false] },
    { id: 'd', type: 'essay', mod: 2, kb: 1, diff: 3, q: '?', model: 'm', rubric: ['r1', 'r2', 'r3'] },
  ],
};

test('jawaban ganda tidak peduli urutan; analisis harus lengkap benar', () => {
  assert.equal(C.isCorrect(bank.questions[1], [2, 0]), true);
  assert.equal(C.isCorrect(bank.questions[1], [0]), false);
  assert.equal(C.isCorrect(bank.questions[2], [true, null]), false);
  assert.equal(C.isAnswered(bank.questions[2], [null, null]), false);
  assert.equal(C.isCorrect(bank.questions[3], 'teks'), null);
});

test('grade murni: tidak menyentuh jam bila now diberikan', () => {
  const s: C.Session = { id: 's1', code: 'UJI1', mode: 'ujian', qids: ['a', 'b', 'c', 'd'], answers: { a: 1, b: [0], d: 'x' }, essay: { d: [true, false, true] }, startedAt: 1000 };
  const r = C.grade(s, bank, 61000);
  assert.deepEqual([r.total, r.correct, r.wrong, r.blank, r.score, r.durationSec, r.id], [3, 1, 1, 1, 33.3, 60, 'h61000']);
  assert.deepEqual(r.byMod, { 1: { c: 1, t: 2 }, 2: { c: 0, t: 1 } });
  assert.deepEqual(r.essays, [{ id: 'd', got: 2, max: 3, answered: true }]);
});

test('paket: esai hanya di mode belajar, n dibatasi, urut per modul', () => {
  const cfg: C.PackConfig = { mode: 'ujian', n: 10, diff: '0', src: 'acak', mods: [1, 2] };
  const p = C.buildPack(bank, [], cfg, () => 0.42);
  assert.deepEqual(p.picked.map((q) => q.id).sort(), ['a', 'b', 'c']);
  assert.ok(p.picked.every((q, i, a) => !i || a[i - 1].mod <= q.mod));
  assert.deepEqual(Object.keys(p.order).sort(), ['a', 'b']);
  const b = C.buildPack(bank, [], { ...cfg, mode: 'belajar', n: 2 }, () => 0.1);
  assert.equal(b.picked.length, 2);
});

test('remedial hanya soal yang terakhir salah', () => {
  const h = { id: 'h1', sid: 's', code: 'UJI1', name: 'Uji', mode: 'ujian', at: 1, total: 2, correct: 1, wrong: 1, blank: 0, score: 50, byMod: {}, wrongIds: ['b'], essays: [], durationSec: 1, qids: ['a', 'b'] };
  const st = C.qStats(bank, [h]);
  assert.deepEqual(st.review, ['b']);
  assert.deepEqual(C.poolFor(bank, { mode: 'ujian', n: 5, diff: '0', src: 'remedial', mods: [1, 2] }, st).map((q) => q.id), ['b']);
});

test('format ujian & batas minimum', () => {
  assert.deepEqual(C.examFormat(undefined, bank), { n: 3, target: 3, minutes: 30, calc: false });
  assert.deepEqual(C.examFormat({ code: 'X', sum: { obj: 20, exam: { n: 50 } } }, undefined), { n: 20, target: 50, minutes: 60, calc: false });
  assert.equal(C.minScore(null), 30);
  assert.equal(C.minScore({ minScore: 45 }), 45);
  assert.equal(C.minScore({ minScore: null }), 30);
});

test('pencarian toleran salah ketik', () => {
  const rows = [C.courseRow(['EKMA4483', 'e-Bisnis', 1, 50, 60]), C.courseRow(['ADBI4211', 'Manajemen Risiko dan Asuransi', 1, 50, 60])];
  assert.deepEqual(C.findCourses(rows, 'asurasni').map((r) => r.code), []);
  assert.deepEqual(C.findCourses(rows, 'asuransi').map((r) => r.code), ['ADBI4211']);
  assert.deepEqual(C.findCourses(rows, 'risko').map((r) => r.code), ['ADBI4211']);
  assert.deepEqual(C.findCourses(rows, 'ekma').map((r) => r.code), ['EKMA4483']);
  assert.deepEqual(C.findCourses(rows, '  '), []);
});
