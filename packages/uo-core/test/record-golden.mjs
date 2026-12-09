// Merekam keluaran fungsi logika LAMA dari apps/uo-simulator/index.html sebagai acuan golden.
// Dijalankan sekali sebelum migrasi (dan bisa diulang pada commit lama untuk memeriksa).
// Pemakaian: node packages/uo-core/test/record-golden.mjs <index.html> <dir-bank> <keluaran.json>
import fs from 'node:fs';
import vm from 'node:vm';
import path from 'node:path';

const [html, bankDir, out] = process.argv.slice(2);
const src = fs.readFileSync(html, 'utf8');
const js = [...src.matchAll(/<script>([\s\S]*?)<\/script>/g)].map((m) => m[1]).sort((a, b) => b.length - a.length)[0];
const lines = js.split('\n');
// Ambil definisi top-level berdasarkan nama (function x(...){...} atau const x=...), sampai baris definisi berikutnya.
function grab(name) {
  const start = lines.findIndex((l) => new RegExp(`^(?:async\\s+)?function\\s+${name}\\(|^const\\s+${name}\\s*=`).test(l));
  if (start < 0) throw new Error('tidak ketemu: ' + name);
  let end = start + 1;
  while (end < lines.length && !/^(?:async\s+)?function\s|^const\s|^let\s|^\/\*|^$/.test(lines[end])) end++;
  return lines.slice(start, end).join('\n');
}
const names = ['L', 'CAUSE', 'MIN_UAS', 'mergeHist', 'bank', 'sumOf', 'minOf', 'fmtOf', 'qById', 'shuffle', 'isAnswered', 'isCorrect', 'grade', 'qStats', 'poolFor', 'buildPack', 'fmt', 'ansText', 'keyText', 'nz', 'near', 'lxRow', 'lxScore'];
const code = names.map(grab).join('\n') + '\n;({L,CAUSE,MIN_UAS,mergeHist,minOf,fmtOf,shuffle,isAnswered,isCorrect,grade,qStats,poolFor,buildPack,fmt,ansText,keyText,nz,near,lxRow,lxScore})';

// RNG deterministik (mulberry32) dan jam tetap, agar hasil bisa diulang.
function rng(seed) { return function () { seed |= 0; seed = (seed + 0x6d2b79f5) | 0; let t = Math.imul(seed ^ (seed >>> 15), 1 | seed); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; }
const banks = {};
for (const f of fs.readdirSync(bankDir).filter((f) => f.endsWith('.json'))) {
  const b = JSON.parse(fs.readFileSync(path.join(bankDir, f), 'utf8'));
  if (b && b.code && b.questions) banks[b.code] = b;
}
const codes = Object.keys(banks).sort();
let NOW = 1765000000000;
const S = { banks, courses: codes.map((c) => ({ code: c, name: banks[c].name })), history: [] };
const ctx = { S, Math: Object.create(Math), Date: { now: () => NOW }, Number, String, Set, Map, Object, Array, JSON, local: { get: () => null }, PUB: null };
ctx.Math.random = rng(1);
vm.createContext(ctx);
const F = vm.runInContext(code, ctx);
const setSeed = (s) => { ctx.Math.random = rng(s); };

// Jawaban buatan untuk tiap soal: kunci, salah, kosong, sebagian.
function answersFor(q, kind) {
  const n = (q.opts || q.comboOpts || []).length || 5;
  switch (q.type) {
    case 'multiple': return kind === 'key' ? [...q.ans].reverse() : kind === 'part' ? q.ans.slice(0, 1) : kind === 'blank' ? [] : [...new Set([...(q.ans), (q.ans[0] + 1) % n])];
    case 'analysis': return kind === 'key' ? [...q.ans] : kind === 'blank' ? q.ans.map(() => null) : kind === 'part' ? q.ans.map((v, i) => (i ? null : v)) : q.ans.map((v) => !v);
    case 'essay': return kind === 'blank' ? '   ' : 'jawaban esai uji';
    case 'cause': return kind === 'key' ? q.ans : kind === 'blank' ? null : (q.ans + 1) % 5;
    default: return kind === 'key' ? q.ans : kind === 'blank' ? null : (q.ans + 1) % n;
  }
}
const G = { constants: { L: F.L, CAUSE: F.CAUSE, MIN_UAS: F.MIN_UAS }, questions: [], packs: [], grades: [], stats: [], fmt: [], search: [], fmtOf: [], minOf: [], merge: null };
const kinds = ['key', 'wrong', 'blank', 'part'];
for (const c of codes) for (const q of banks[c].questions) {
  for (const k of kinds) {
    const a = answersFor(q, k);
    const order = q.opts ? q.opts.map((_, i) => i).reverse() : undefined;
    G.questions.push({ code: c, id: q.id, kind: k, a, order, answered: F.isAnswered(q, a), correct: F.isCorrect(q, a), ansText: F.ansText(q, a, order), keyText: q.type === 'essay' ? null : F.keyText(q, order) });
  }
}
// Riwayat buatan → statistik & paket untuk berbagai konfigurasi.
let seed = 7;
for (const c of codes) {
  const B = banks[c];
  const mods = Object.keys(B.modules).map(Number);
  S.history = [];
  for (let h = 0; h < 3; h++) {
    setSeed(seed++); NOW += 3600e3;
    const cfg = { mode: 'ujian', n: 20, minutes: 60, diff: '0', src: 'acak', mods };
    const { picked, order } = F.buildPack(c, cfg);
    const s = { id: 's' + NOW, code: c, mode: 'ujian', qids: picked.map((q) => q.id), order, answers: {}, essay: {}, startedAt: NOW - 1800e3 };
    picked.forEach((q, i) => { s.answers[q.id] = answersFor(q, kinds[(i + h) % 4]); if (q.type === 'essay') s.essay[q.id] = q.rubric.map((_, j) => j % 2 === 0); });
    const g = F.grade(s); g.qids = s.qids;
    G.grades.push({ code: c, session: s, now: NOW, result: g });
    S.history = [g, ...S.history];
  }
  G.stats.push({ code: c, history: S.history, result: F.qStats(c) });
  for (const cfg of [
    { mode: 'ujian', n: 15, diff: '0', src: 'acak', mods },
    { mode: 'belajar', n: 30, diff: '0', src: 'rotasi', mods: mods.slice(0, 2) },
    { mode: 'evaluasi', n: 10, diff: '0', src: 'acak', mods },
    { mode: 'ujian', n: 10, diff: '2', src: 'remedial', mods },
    { mode: 'belajar', n: 50, diff: '1', src: 'acak', mods: mods.slice(-1) },
  ]) {
    setSeed(seed); const pool = F.poolFor(c, cfg).map((q) => q.id);
    setSeed(seed); const p = F.buildPack(c, cfg);
    G.packs.push({ code: c, seed: seed++, cfg, history: S.history, pool, picked: p.picked.map((q) => q.id), order: p.order });
  }
  G.fmtOf.push({ code: c, result: F.fmtOf(c) });
  G.minOf.push({ code: c, result: F.minOf(c) });
}
for (const ms of [0, 999, 1000, 59000, 61000, 3599000, 3600000, 3725000, -5]) G.fmt.push({ ms, out: F.fmt(ms) });
const rows = [['EKMA4483', 'e-Bisnis', 1, 50, 60, [], 0], ['ADBI4211', 'Manajemen Risiko dan Asuransi', 1, 50, 60, [], 0], ['ADPU4341', 'Hukum Administrasi Negara', 0, 0, 0, [], 0], ['FSAB4104', 'Corporate Governance (Tata Kelola Korporasi)', 1, 40, 90, [], 0]].map(F.lxRow);
for (const q of ['ekma', 'EKMA4483', 'bisnis', 'e bisnis', 'manajemen risko', 'asuransi', 'hukum admin', 'tata kelola', 'korporasi', 'xyz', '', 'Tata  Kélola!']) {
  const t = F.nz(q); G.search.push({ q, nz: t, scores: rows.map((r) => F.lxScore(r, t)) });
}
G.searchRows = rows;
G.merge = { a: [{ id: 'h1', at: 1 }, { id: 'h2', at: 5 }], b: [{ id: 'h2', at: 5, x: 1 }, { id: 'h3', at: 3 }] };
G.merge.out = F.mergeHist(G.merge.a, G.merge.b);
fs.writeFileSync(out, JSON.stringify(G));
console.log('golden:', G.questions.length, 'jawaban,', G.grades.length, 'penilaian,', G.packs.length, 'paket,', G.search.length, 'pencarian →', out, Math.round(fs.statSync(out).size / 1024) + ' KB');
