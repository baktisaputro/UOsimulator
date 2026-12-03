/*
 * crawler.js — berjalan HANYA di frame atas tab reader.
 * Membaca daftar isi reader, lalu membuka halaman modul satu per satu memakai
 * navigasi bab milik reader sendiri dan mengambil teks yang tampil di layar.
 * Tidak membaca cookie/token dan tidak memanggil endpoint apa pun.
 */
(function () {
  "use strict";
  if (window !== window.top) return;
  if (globalThis.__UTX_CRAWLER__) return;
  globalThis.__UTX_CRAWLER__ = true;

  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const JOB_KEY = "utx_job";
  const bookKey = (id) => "utx_book_" + id;
  let running = null; // { cancel: boolean }

  function readerMatch() {
    return location.hash.match(/#\/book\/(\d+)\/reader(?:\/chapter\/(\d+))?/);
  }

  function readToc() {
    const seen = new Map();
    for (const a of document.querySelectorAll('a[href*="/chapter/"]')) {
      const ch = parseInt(a.getAttribute("href").split("/chapter/")[1], 10);
      if (Number.isNaN(ch) || seen.has(ch)) continue;
      seen.set(ch, { ch, label: (a.textContent || "").replace(/\s+/g, " ").trim() });
    }
    return [...seen.values()].sort((a, b) => a.ch - b.ch);
  }

  function bookInfo() {
    const m = readerMatch();
    if (!m) return { inReader: false, inLibrary: /#\/(library|book)/.test(location.hash), loggedOut: /#\/login/.test(location.hash) };
    const toc = readToc();
    const last = toc.length ? toc[toc.length - 1].ch : null;
    const modRe = /^(modul|moudl)\s*0*(\d+)\s*[:.\-]?\s*(.*)$/i;
    const heads = toc.filter((t) => modRe.test(t.label));
    const modules = heads.map((t, i) => {
      const mm = t.label.match(modRe);
      const end = (heads[i + 1] ? heads[i + 1].ch : last + 1) - 1;
      return { key: String(+mm[2]), label: "Modul " + +mm[2], title: mm[3] || "", from: t.ch, to: end, pages: end - t.ch + 1 };
    });
    if (heads.length && heads[0].ch > 0) {
      modules.unshift({ key: "0", label: "Tinjauan Mata Kuliah", title: "", from: 0, to: heads[0].ch - 1, pages: heads[0].ch });
    }
    return {
      inReader: true,
      bookId: m[1],
      libCode: document.title || "Buku",
      currentCh: m[2] != null ? +m[2] : null,
      tocCount: toc.length,
      modules,
      labels: Object.fromEntries(toc.map((t) => [t.ch, t.label]))
    };
  }

  const containerText = () => {
    const c = document.querySelector("#epubContainer");
    return c ? c.innerText.trim() : "";
  };

  async function readChapter(bookId, ch) {
    const target = "#/book/" + bookId + "/reader/chapter/" + ch;
    const before = containerText();
    if (location.hash === target && before.length > 15) return globalThis.UTPOC_extract(window).text;
    location.hash = target;
    const t0 = performance.now();
    while (performance.now() - t0 < 6000) {
      await sleep(150);
      if (running && running.cancel) return null;
      const t = containerText();
      if (t.length > 15 && t !== before) {
        await sleep(250);
        return globalThis.UTPOC_extract(window).text;
      }
    }
    return null; // halaman kosong, gambar saja, atau gagal dimuat
  }

  async function setJob(job) {
    job.updatedAt = Date.now();
    await chrome.storage.local.set({ [JOB_KEY]: job });
    const pct = job.totalPages ? Math.floor((job.donePages / job.totalPages) * 100) : 0;
    chrome.runtime.sendMessage({ type: "UTX_BADGE", text: job.status === "running" ? pct + "%" : job.status === "done" ? "✓" : "", done: job.status === "done" }).catch(() => {});
  }

  async function start(keys) {
    if (running) return { ok: false, error: "Pengambilan lain masih berjalan." };
    const info = bookInfo();
    if (!info.inReader) return { ok: false, error: "Tab ini bukan halaman reader." };
    const mods = info.modules.filter((m) => keys.includes(m.key));
    if (!mods.length) return { ok: false, error: "Pilih minimal satu modul." };
    running = { cancel: false };
    const startHash = location.hash;
    const job = {
      status: "running", bookId: info.bookId, libCode: info.libCode, startedAt: Date.now(),
      totalPages: mods.reduce((n, m) => n + m.pages, 0), donePages: 0, words: 0, msPerPage: null,
      modules: mods.map((m) => ({ key: m.key, label: m.label, title: m.title, total: m.pages, done: 0, words: 0, missing: 0, state: "waiting" })),
      current: null
    };
    await setJob(job);
    (async () => {
      const store = (await chrome.storage.local.get(bookKey(info.bookId)))[bookKey(info.bookId)] || { bookId: info.bookId, libCode: info.libCode, modules: {} };
      try {
        for (const [mi, m] of mods.entries()) {
          const jm = job.modules[mi];
          jm.state = "running";
          const pages = [];
          for (let ch = m.from; ch <= m.to; ch++) {
            if (running.cancel) break;
            job.current = { key: m.key, label: m.label, page: ch - m.from + 1, of: m.pages, pageLabel: info.labels[ch] || "" };
            const t0 = performance.now();
            const text = await readChapter(info.bookId, ch);
            const dt = performance.now() - t0;
            job.msPerPage = job.msPerPage ? job.msPerPage * 0.8 + dt * 0.2 : dt;
            if (text) {
              const w = text.split(/\s+/).length;
              pages.push({ ch, label: info.labels[ch] || "", text });
              jm.words += w; job.words += w;
            } else {
              jm.missing++;
            }
            jm.done++; job.donePages++;
            await setJob(job);
          }
          if (running.cancel) { jm.state = "cancelled"; break; }
          jm.state = "done";
          store.modules[m.key] = { label: m.label, title: m.title, pages, words: jm.words, missing: jm.missing, total: m.pages, savedAt: Date.now() };
          store.libCode = info.libCode;
          await chrome.storage.local.set({ [bookKey(info.bookId)]: store });
        }
        job.status = running.cancel ? "cancelled" : "done";
      } catch (e) {
        job.status = "error"; job.error = String((e && e.message) || e);
      }
      job.current = null; job.finishedAt = Date.now();
      await setJob(job);
      running = null;
      location.hash = startHash; // kembalikan pembaca ke halaman awal
    })();
    return { ok: true };
  }

  chrome.runtime.onMessage.addListener((msg, _sender, sendResponse) => {
    if (!msg || !msg.type || !msg.type.startsWith("UTX_")) return;
    if (msg.type === "UTX_INFO") { sendResponse({ ok: true, info: bookInfo(), running: !!running }); return; }
    if (msg.type === "UTX_START") { start(msg.keys || []).then(sendResponse); return true; }
    if (msg.type === "UTX_CANCEL") { if (running) running.cancel = true; sendResponse({ ok: true }); return; }
    if (msg.type === "UTX_PAGE") { sendResponse({ ok: true, text: globalThis.UTPOC_extract(window).text }); return; }
  });
})();
