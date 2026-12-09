/**
 * Antrean sinkron offline: hasil simulasi dan sesi aktif disimpan dulu di perangkat, lalu dikirim ke server
 * saat ada koneksi. Penyimpanan, jaringan, jam, dan pewaktu diberikan dari luar, supaya web (localStorage,
 * fetch) dan aplikasi NSH (Storage, http) memakai logika yang sama.
 *
 * Aturan:
 * - Antrean per pengguna di satu kunci penyimpanan: { a: { [idHasil]: hasil }, act?: sesi | null, actAt? }.
 * - Galat 4xx selain 408 dan 429 bersifat permanen: item dibuang dan `onRejected` dipanggil sekali.
 * - Galat lain (jaringan, 5xx, 408, 429) dicoba ulang dengan jeda 2, 4, 8, ... sampai 30 detik.
 * - 409 pada sesi aktif berarti sesi sudah dilanjutkan di perangkat lain: `onMoved(sesi)`.
 * - Sesi aktif yang diganti saat sedang dikirim tidak terhapus; versi terbaru dikirim berikutnya.
 */

/** ok: tersimpan · saving: sedang mengirim (> 0,7 dtk) · off: terputus · back: baru tersambung lagi (5 dtk). */
export type SyncState = 'ok' | 'saving' | 'off' | 'back';

export interface SyncStorage {
  get(key: string): any;
  set(key: string, value: any): void;
  del(key: string): void;
}

export interface Pending<H = any, S = any> {
  a: Record<string, H>;
  act?: S | null;
  actAt?: number;
}

export interface SyncOptions<H = any, S = any> {
  /** Kunci antrean, biasanya per pengguna (mis. `pend:<idPengguna>`). */
  key: () => string;
  storage: SyncStorage;
  /** Kirim satu hasil. Gagal dengan objek galat yang punya `status` HTTP, atau tanpa status bila jaringan putus. */
  sendAttempt: (h: H) => Promise<unknown>;
  /** Simpan (sesi) atau hapus (null) sesi aktif di server. */
  sendActive: (s: S | null) => Promise<unknown>;
  /** false: antrean tidak mengirim (mis. mode tanpa akun). Bawaan: selalu aktif. */
  enabled?: () => boolean;
  now?: () => number;
  setTimer?: (fn: () => void, ms: number) => any;
  clearTimer?: (id: any) => void;
  onState?: (st: SyncState) => void;
  onMoved?: (s: S) => void;
  onRejected?: () => void;
  /** Galat yang berarti sesi login berakhir: antrean berhenti diam-diam dan menunggu login ulang. */
  isSessionEnded?: (e: any) => boolean;
}

export interface SyncQueue<H = any, S = any> {
  readonly state: SyncState;
  /** Jeda coba ulang berikutnya (ms). */
  readonly wait: number;
  get(): Pending<H, S>;
  has(): boolean;
  /** Antrekan hasil lalu langsung coba kirim. */
  attempt(h: H): void;
  /** Catat sesi aktif terbaru (null = hapus). Dikirim pada `flush` berikutnya. */
  active(s: S | null): void;
  flush(): Promise<void>;
  /** Perangkat kembali online: jeda direset lalu langsung coba kirim. */
  online(): void;
  /** Perangkat offline. */
  offline(): void;
}

export const SYNC_RETRY_MIN = 2000;
export const SYNC_RETRY_MAX = 30000;

/** Galat yang tidak akan berhasil bila diulang (4xx selain 408 Request Timeout dan 429 Too Many Requests). */
export function isPermanentError(e: any): boolean {
  return !!(e && e.status >= 400 && e.status < 500 && e.status !== 408 && e.status !== 429);
}

export function createSyncQueue<H extends { id: string } = any, S = any>(o: SyncOptions<H, S>): SyncQueue<H, S> {
  const now = o.now || (() => Date.now());
  const G = globalThis as any; // tanpa tipe DOM/Node: pewaktu bawaan diambil dari lingkungan (browser, Node, QuickJS NSH)
  const setT = o.setTimer || ((fn: () => void, ms: number) => G.setTimeout(fn, ms));
  const clearT = o.clearTimer || ((id: any) => G.clearTimeout(id));
  const enabled = o.enabled || (() => true);
  const ended = o.isSessionEnded || ((e: any) => !!(e && e.message === 'sesi berakhir'));
  const own = (p: object, k: string) => Object.prototype.hasOwnProperty.call(p, k);
  let st: SyncState = 'ok';
  let t: any = null;
  let wait = SYNC_RETRY_MIN;
  let busy = false;

  const set = (s: SyncState) => { st = s; if (o.onState) o.onState(s); };
  const get = (): Pending<H, S> => o.storage.get(o.key()) || { a: {} };
  const put = (p: Pending<H, S>) => { if (own(p, 'act') || Object.keys(p.a).length) o.storage.set(o.key(), p); else o.storage.del(o.key()); };
  const has = () => { const p = get(); return own(p, 'act') || Object.keys(p.a).length > 0; };
  const dropAct = (at: number | undefined) => { const p = get(); if (p.actAt === at) { delete p.act; delete p.actAt; put(p); } };
  const rejected = () => { if (enabled()) set('ok'); if (o.onRejected) o.onRejected(); };

  async function flush(): Promise<void> {
    if (busy || !enabled()) return;
    clearT(t);
    if (!has()) { set('ok'); return; }
    busy = true;
    const slow = setT(() => { if (busy && st !== 'off') set('saving'); }, 700);
    let fail: any = null;
    try {
      let p = get();
      for (const id of Object.keys(p.a)) {
        try { await o.sendAttempt(p.a[id]); } catch (e) { if (!isPermanentError(e)) throw e; fail = e; }
        p = get(); delete p.a[id]; put(p);
      }
      p = get();
      if (own(p, 'act')) {
        const s = p.act as S | null, at = p.actAt;
        try { await o.sendActive(s); }
        catch (e: any) {
          if (e && e.status === 409) { dropAct(at); if (o.onMoved) o.onMoved(s as S); }
          else if (isPermanentError(e)) fail = e;
          else throw e;
        }
        dropAct(at);
      }
      busy = false; clearT(slow);
      if (has()) return flush();
      wait = SYNC_RETRY_MIN;
      if (fail) return rejected();
      if (st === 'off') { set('back'); setT(() => { if (st === 'back') set('ok'); }, 5000); } else set('ok');
    } catch (e) {
      busy = false; clearT(slow);
      if (ended(e)) return;
      set('off'); t = setT(() => { flush(); }, wait); wait = Math.min(wait * 2, SYNC_RETRY_MAX);
    }
  }

  return {
    get state() { return st; },
    get wait() { return wait; },
    get, has, flush,
    attempt(h) { const p = get(); p.a[h.id] = h; put(p); flush(); },
    active(s) { const p = get(); p.act = s || null; p.actAt = now(); put(p); },
    online() { wait = SYNC_RETRY_MIN; flush(); },
    offline() { if (enabled()) set('off'); },
  };
}
