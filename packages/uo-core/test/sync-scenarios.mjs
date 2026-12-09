// Skenario antrean sinkron dan lingkungan palsu (jam virtual, pewaktu, penyimpanan, jaringan berskrip).
// Dipakai dua pihak: record-fase2b.mjs menjalankannya pada objek SY LAMA di index.html, dan
// sync.test.ts menjalankannya pada createSyncQueue. Jejak keduanya harus identik.
//
// Balasan jaringan per panggilan, berurutan: 'ok', 'net' (tanpa status, mis. offline), angka status HTTP,
// atau 'sesi' (galat "sesi berakhir"). Objek { r, ms } menunda balasan ms milidetik. Bila habis: 'ok'.

export const SCENARIOS = [
  { name: 'kirim hasil langsung berhasil', replies: ['ok'], steps: [['att', 'a1']] },
  { name: 'offline lalu online lagi', replies: ['net', 'net', 'ok'], steps: [['att', 'a1'], ['tick', 2000], ['online'], ['tick', 6000]] },
  { name: 'jeda berlipat sampai batas 30 dtk', replies: ['net', 'net', 'net', 'net', 'net', 'net', 'ok'], steps: [['att', 'a1'], ['tick', 2000], ['tick', 4000], ['tick', 8000], ['tick', 16000], ['tick', 30000], ['tick', 30000], ['tick', 6000]] },
  { name: 'galat permanen 422 dibuang dan dilaporkan', replies: [422], steps: [['att', 'a1']] },
  { name: '429 dianggap sementara', replies: [429, 'ok'], steps: [['att', 'a1'], ['tick', 2000]] },
  { name: '408 dianggap sementara', replies: [408, 'ok'], steps: [['att', 'a1'], ['tick', 2000]] },
  { name: 'galat server 500 dicoba ulang', replies: [500, 500, 'ok'], steps: [['att', 'a1'], ['tick', 2000], ['tick', 4000]] },
  { name: 'sesi aktif disimpan', replies: ['ok'], steps: [['act', 's1'], ['flush']] },
  { name: 'sesi aktif dihapus', replies: ['ok'], steps: [['act', null], ['flush']] },
  { name: 'konflik 409: sesi pindah perangkat', replies: [409], steps: [['act', 's1'], ['flush']] },
  { name: 'galat permanen 403 pada sesi aktif', replies: [403], steps: [['act', 's1'], ['flush']] },
  { name: 'sesi berakhir: berhenti tanpa mengubah status', replies: ['sesi'], steps: [['att', 'a1'], ['tick', 5000]] },
  { name: 'balasan lambat menampilkan menyimpan', replies: [{ r: 'ok', ms: 1500 }], steps: [['att', 'a1'], ['tick', 2000]] },
  { name: 'hasil kedua masuk saat sibuk', replies: [{ r: 'ok', ms: 1000 }, 'ok'], steps: [['att', 'a1'], ['tick', 300], ['att', 'a2'], ['tick', 2000]] },
  { name: 'sesi aktif berganti saat dikirim', replies: [{ r: 'ok', ms: 1000 }, 'ok'], steps: [['act', 's1'], ['flush'], ['tick', 300], ['act', 's2'], ['tick', 2000]] },
  { name: 'hasil dan sesi aktif bersama, satu terputus', replies: ['ok', 'net', 'ok'], steps: [['att', 'a1'], ['act', 's1'], ['att', 'a2'], ['tick', 2000]] },
  { name: 'event offline saat diam lalu online', replies: [], steps: [['offline'], ['online']] },
  { name: 'offline saat ada antrean, lalu online', replies: ['net', 'ok'], steps: [['att', 'a1'], ['offline'], ['online'], ['tick', 6000]] },
  { name: 'flush dengan antrean kosong', replies: [], steps: [['flush']] },
];

/** Menjalankan satu skenario. `make(env)` membuat antrean yang diuji dan mengembalikan pengendali
 *  { att, act, flush, online, offline, has, get, st, note }. Mengembalikan jejak kejadian. */
export async function runScenario(sc, make) {
  const log = [];
  let now = 1765000000000;
  let seq = 0;
  const timers = new Map();
  const replies = [...sc.replies];
  const mem = {};
  const env = {
    now: () => now,
    setTimeout: (fn, ms) => { const id = ++seq; timers.set(id, { at: now + (ms || 0), fn }); log.push(['timer', ms || 0]); return id; },
    clearTimeout: (id) => { timers.delete(id); },
    storage: {
      get: (k) => (k in mem ? JSON.parse(mem[k]) : null),
      set: (k, v) => { mem[k] = JSON.stringify(v); },
      del: (k) => { delete mem[k]; },
    },
    state: (st) => log.push(['st', st]),
    moved: (s) => log.push(['moved', s && s.id]),
    send: (method, path, body) => {
      const what = body ? (body.h ? body.h.id : body.s ? body.s.id : null) : null;
      log.push(['send', method, path, what]);
      const rep = replies.length ? replies.shift() : 'ok';
      const r = typeof rep === 'object' ? rep.r : rep;
      const ms = typeof rep === 'object' ? rep.ms : 0;
      return new Promise((res, rej) => {
        const done = () => {
          if (r === 'ok') res({ ok: true });
          else if (r === 'net') rej(new Error('jaringan'));
          else if (r === 'sesi') rej(new Error('sesi berakhir'));
          else rej(Object.assign(new Error('HTTP ' + r), { status: r }));
        };
        if (ms) { const id = ++seq; timers.set(id, { at: now + ms, fn: done }); } else done();
      });
    },
  };
  const q = make(env);
  const drain = async () => { for (let i = 0; i < 30; i++) await new Promise((r) => setImmediate(r)); };
  const tick = async (ms) => {
    const end = now + ms;
    for (;;) {
      let next = null;
      for (const [id, t] of timers) if (t.at <= end && (!next || t.at < next[1].at || (t.at === next[1].at && id < next[0]))) next = [id, t];
      if (!next) break;
      timers.delete(next[0]); now = next[1].at; next[1].fn(); await drain();
    }
    now = end;
  };
  const obj = (id) => (id === null ? null : { id, code: 'EKMA4483' });
  for (const [op, arg] of sc.steps) {
    log.push(['do', op, arg ?? null]);
    if (op === 'att') q.att({ id: arg, code: 'EKMA4483' });
    else if (op === 'act') q.act(obj(arg));
    else if (op === 'flush') q.flush();
    else if (op === 'online') q.online();
    else if (op === 'offline') q.offline();
    else if (op === 'tick') { await tick(arg); }
    await drain();
    const p = q.get();
    log.push(['snap', q.st(), q.has(), Object.keys(p.a), Object.prototype.hasOwnProperty.call(p, 'act') ? (p.act ? p.act.id : null) : 'tanpa', q.note()]);
  }
  return log;
}
