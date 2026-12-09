// Uji golden: uo-core harus menghasilkan keluaran yang SAMA PERSIS dengan fungsi lama di simulator web
// (direkam oleh record-golden.mjs dari apps/uo-simulator/index.html sebelum migrasi).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import * as C from '../src/index.ts';

const here = path.dirname(new URL(import.meta.url).pathname);
const G = JSON.parse(fs.readFileSync(path.join(here, 'golden/golden.json'), 'utf8'));
const bankDir = path.join(here, '../../../apps/web/database/seeders/banks');
const banks: Record<string, C.Bank> = {};
for (const f of fs.readdirSync(bankDir).filter((f) => f.endsWith('.json'))) {
  const b = JSON.parse(fs.readFileSync(path.join(bankDir, f), 'utf8'));
  banks[b.code] = b;
}
const q = (code: string, id: string) => banks[code].questions.find((x) => x.id === id)!;
function rng(seed: number) { return function () { seed |= 0; seed = (seed + 0x6d2b79f5) | 0; let t = Math.imul(seed ^ (seed >>> 15), 1 | seed); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; }

test('konstanta sama', () => {
  assert.equal(C.LETTERS, G.constants.L);
  assert.deepEqual([...C.CAUSE], G.constants.CAUSE);
  assert.equal(C.MIN_UAS, G.constants.MIN_UAS);
});

test(`penilaian per soal (${G.questions.length} kombinasi jawaban)`, () => {
  for (const g of G.questions) {
    const Q = q(g.code, g.id);
    const where = `${g.code}/${g.id}/${g.kind}`;
    assert.equal(C.isAnswered(Q, g.a), g.answered, where);
    assert.equal(C.isCorrect(Q, g.a), g.correct, where);
    assert.equal(C.answerText(Q, g.a, g.order), g.ansText, where);
    if (g.keyText !== null) assert.equal(C.keyText(Q, g.order), g.keyText, where);
  }
});

test('nilai sesi', () => {
  for (const g of G.grades) {
    const r = C.grade(g.session, banks[g.code], g.now);
    r.qids = g.session.qids;
    assert.deepEqual(r, g.result, g.code);
  }
});

test('statistik soal dari riwayat', () => {
  for (const g of G.stats) assert.deepEqual(C.qStats(banks[g.code], g.history), g.result, g.code);
});

test('kumpulan dan paket soal (RNG berbenih)', () => {
  for (const g of G.packs) {
    const B = banks[g.code];
    const where = `${g.code} ${JSON.stringify(g.cfg)}`;
    assert.deepEqual(C.poolFor(B, g.cfg, C.qStats(B, g.history)).map((x) => x.id), g.pool, where);
    const p = C.buildPack(B, g.history, g.cfg, rng(g.seed));
    assert.deepEqual(p.picked.map((x) => x.id), g.picked, where);
    assert.deepEqual(p.order, g.order, where);
  }
});

test('format ujian dan batas minimum', () => {
  for (const g of G.fmtOf) assert.deepEqual(C.examFormat({ code: g.code, name: banks[g.code].name }, banks[g.code]), g.result, g.code);
  for (const g of G.minOf) assert.equal(C.minScore(banks[g.code]), g.result, g.code);
});

test('format waktu, gabung riwayat, pencarian', () => {
  for (const g of G.fmt) assert.equal(C.formatDuration(g.ms), g.out, String(g.ms));
  assert.deepEqual(C.mergeHistory(G.merge.a, G.merge.b), G.merge.out);
  const rows = G.searchRows as C.CourseRow[];
  for (const g of G.search) {
    assert.equal(C.normalize(g.q), g.nz, g.q);
    assert.deepEqual(rows.map((r) => C.scoreRow(r, g.nz)), g.scores, g.q);
  }
});
