// Merekam acuan golden Fase 2 tahap 2 dari kode LAMA di apps/uo-simulator/index.html:
// - rekap layar hasil (ekspresi di awal vResult), untuk 18 sesi golden x variasi riwayat/target;
// - jejak antrean sinkron (objek SY + syncFail) pada skenario offline/online/galat, dengan jaringan,
//   penyimpanan, dan pewaktu palsu.
// Pemakaian: node packages/uo-core/test/record-fase2b.mjs <index.html> <uo-core.js> <golden.json> <keluaran.json>
import fs from 'node:fs';
import vm from 'node:vm';
import { SCENARIOS, runScenario } from './sync-scenarios.mjs';

const [html, coreJs, goldenPath, out] = process.argv.slice(2);
const src = fs.readFileSync(html, 'utf8');
const js = [...src.matchAll(/<script>([\s\S]*?)<\/script>/g)].map((m) => m[1]).sort((a, b) => b.length - a.length)[0];
const G = JSON.parse(fs.readFileSync(goldenPath, 'utf8'));
const lines = js.split('\n');
function grab(name) {
  const start = lines.findIndex((l) => new RegExp(`^(?:async\\s+)?function\\s+${name}\\(|^const\\s+${name}\\s*=`).test(l));
  if (start < 0) throw new Error('tidak ketemu: ' + name);
  return lines[start];
}
function slice(from, to) {
  const a = js.indexOf(from); if (a < 0) throw new Error('tidak ketemu: ' + from);
  const b = js.indexOf(to, a); if (b < 0) throw new Error('tidak ketemu: ' + to);
  return js.slice(a, b);
}

/* ---------- rekap hasil ---------- */
const bankDir = new URL('../../../apps/web/database/seeders/banks/', import.meta.url).pathname;
const banks = {};
for (const f of fs.readdirSync(bankDir).filter((f) => f.endsWith('.json'))) { const b = JSON.parse(fs.readFileSync(bankDir + f, 'utf8')); banks[b.code] = b; }
const store = {};
const S = { banks, courses: Object.keys(banks).map((c) => ({ code: c, name: banks[c].name })), history: [], trial: null };
const ctx = { S, Math, Number, String, Set, Map, Object, Array, JSON, Date, local: { get: (k) => store[k] ?? null }, PUB: null, revTab: 'semua' };
vm.createContext(ctx);
vm.runInContext(fs.readFileSync(coreJs, 'utf8'), ctx);
// Ekspresi rekap lama, persis seperti di vResult (dari `const prev=` sampai sebelum `app.innerHTML`).
const body = slice('const prev=h.trial?null:', 'app.innerHTML=');
const need = 'Math.max(1,Math.ceil(T/100*h.total)-h.correct)'; // dari templat "Butuh sekitar N jawaban benar lagi"
if (!js.includes(need)) throw new Error('ekspresi kebutuhan target berubah');
const helpers = ['bank', 'sumOf', 'minOf', 'target', 'qById', 'isAnswered', 'isCorrect'].map(grab).join('\n');
const recap = vm.runInContext(`${helpers}\n;(function(h){${body}\nreturn {prev:prev?prev.id:null,delta,mods,weak,esGot,esMax,list:list.map(r=>[r.i,r.q.id]),trend:trend.map(x=>x.id),T,M,lvl,byType,strong,need:${need}}})`, ctx);

const R = { summaries: [], sync: [] };
const byCode = {};
for (const g of G.grades) {
  const h = { ...g.result, qids: g.session.qids, answers: g.session.answers, order: g.session.order, essay: g.session.essay };
  (byCode[g.code] = byCode[g.code] || []).unshift(h); // terbaru dulu, seperti S.history
}
for (const [code, hist] of Object.entries(byCode)) {
  for (const h of hist) for (const target of [null, 30, 75, 100]) for (const trial of [false, true]) for (const tab of ['semua', 'salah', 'kosong', 'benar']) {
    if (target === null) delete store.target; else store.target = target;
    const hh = trial ? { ...h, trial: true } : h;
    S.history = hist; ctx.revTab = tab;
    R.summaries.push({ code, id: h.id, target, trial, tab, history: hist.map((x) => x.id), out: JSON.parse(JSON.stringify(recap(hh))) });
  }
}

/* ---------- antrean sinkron ---------- */
const syCode = slice('const SY={', "addEventListener('online'") + slice('function syncFail(){', '\n');
for (const sc of SCENARIOS) {
  const trace = await runScenario(sc, (env) => {
    const c = {
      API: { user: { id: 7 } }, S: { route: { v: 'home' }, active: null }, Date: { now: env.now }, Math, Object, JSON, Promise,
      setTimeout: env.setTimeout, clearTimeout: env.clearTimeout, document: { getElementById: () => null },
      local: { get: env.storage.get, set: env.storage.set, del: env.storage.del }, ic: () => '',
      api: (method, path, body, ms) => env.send(method, path, body, ms), movedAway: env.moved, storeNote: '',
    };
    vm.createContext(c);
    vm.runInContext(syCode + `\n;const _set=SY.set;SY.set=function(st){__state(st);return _set.call(this,st)};this.__SY=SY`, Object.assign(c, { __state: env.state }));
    const sy = c.__SY;
    return {
      att: (h) => sy.att(h), act: (s) => sy.act(s), flush: () => sy.flush(), has: () => sy.has(), get: () => sy.get(),
      online: () => { sy.wait = 2000; sy.flush(); }, offline: () => { if (c.API) sy.set('off'); },
      st: () => sy.st, note: () => c.storeNote,
    };
  });
  R.sync.push({ name: sc.name, trace });
}
fs.writeFileSync(out, JSON.stringify(R));
console.log('rekap', R.summaries.length, '| skenario sinkron', R.sync.length);
