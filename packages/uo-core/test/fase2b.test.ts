// Uji golden Fase 2 tahap 2: rekap hasil dan antrean sinkron di uo-core harus SAMA PERSIS dengan kode lama
// di simulator web (direkam oleh record-fase2b.mjs dari apps/uo-simulator/index.html sebelum dipindah).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import * as C from '../src/index.ts';
import { SCENARIOS, runScenario } from './sync-scenarios.mjs';

const here = path.dirname(new URL(import.meta.url).pathname);
const G = JSON.parse(fs.readFileSync(path.join(here, 'golden/golden.json'), 'utf8'));
const R = JSON.parse(fs.readFileSync(path.join(here, 'golden/fase2b.json'), 'utf8'));
const bankDir = path.join(here, '../../../apps/web/database/seeders/banks');
const banks: Record<string, C.Bank> = {};
for (const f of fs.readdirSync(bankDir).filter((f) => f.endsWith('.json'))) {
  const b = JSON.parse(fs.readFileSync(path.join(bankDir, f), 'utf8'));
  banks[b.code] = b;
}
const results: Record<string, C.Result> = {};
for (const g of G.grades) results[g.result.id] = { ...g.result, qids: g.session.qids, answers: g.session.answers, order: g.session.order, essay: g.session.essay };

test(`rekap hasil (${R.summaries.length} kombinasi riwayat, target, percobaan, tab)`, () => {
  for (const g of R.summaries) {
    const h = g.trial ? { ...results[g.id], trial: true } : results[g.id];
    const history = g.history.map((id: string) => results[id]);
    const question = (id: string) => banks[g.code].questions.find((q) => q.id === id);
    const r = C.resultRecap(h, { history, question, target: g.target || 60, min: C.minScore(banks[g.code]) });
    const list = C.reviewList(h, question, g.tab);
    const got = {
      prev: r.prev ? r.prev.id : null, delta: r.delta, mods: r.mods, weak: r.weak, esGot: r.essayGot, esMax: r.essayMax,
      list: list.map((x) => [x.i, x.q.id]), trend: r.trend.map((x) => x.id), T: r.target, M: r.min, lvl: r.level,
      byType: r.byType, strong: r.strong, need: r.need,
    };
    assert.deepEqual(JSON.parse(JSON.stringify(got)), g.out, `${g.code}/${g.id}/t${g.target}/${g.trial}/${g.tab}`);
  }
});

const REJECT_NOTE = 'Sebagian data tidak diterima server, jadi tidak disimpan di akun. Hubungi admin bila ini terus terjadi.';
for (const sc of SCENARIOS) {
  test(`antrean sinkron: ${sc.name}`, async () => {
    const want = R.sync.find((x: any) => x.name === sc.name);
    assert.ok(want, 'skenario belum direkam: ' + sc.name);
    const trace = await runScenario(sc, (env: any) => {
      let note = '';
      const q = C.createSyncQueue({
        key: () => 'pend:7', storage: env.storage, now: env.now, setTimer: env.setTimeout, clearTimer: env.clearTimeout,
        sendAttempt: (h) => env.send('POST', '/attempts', { h }, 20000),
        sendActive: (s) => (s ? env.send('PUT', '/active', { s }, 20000) : env.send('DELETE', '/active', null, 20000)),
        onState: env.state, onMoved: env.moved, onRejected: () => { note = REJECT_NOTE; },
      });
      return {
        att: (h: any) => q.attempt(h), act: (s: any) => q.active(s), flush: () => q.flush(), has: () => q.has(), get: () => q.get(),
        online: () => q.online(), offline: () => q.offline(), st: () => q.state, note: () => note,
      };
    });
    assert.deepEqual(trace, want.trace);
  });
}

test('galat permanen: 4xx selain 408 dan 429', () => {
  for (const s of [400, 401, 403, 404, 409, 422]) assert.equal(C.isPermanentError({ status: s }), true, String(s));
  for (const s of [408, 429, 500, 503]) assert.equal(C.isPermanentError({ status: s }), false, String(s));
  assert.equal(C.isPermanentError(new Error('jaringan')), false);
  assert.equal(C.isPermanentError(null), false);
});
