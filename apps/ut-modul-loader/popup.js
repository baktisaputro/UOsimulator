"use strict";
const HOST = "univterbuka.kotobee.com";
/* Alamat platform UO Simulator: satu konstanta agar domain mudah diganti (PRD §4.7). Hanya untuk membuka tab
   dan membaca versi.json publik; ekstensi tidak mengirim teks modul atau aktivitas baca ke mana pun. */
const PLATFORM = "https://uo.glogor.com";
const LINKS = {
  dashboard: PLATFORM + "/kontribusi",
  compose: PLATFORM + "/admin/questions",
  guide: PLATFORM + "/kontribusi/ekstensi",
  quick: PLATFORM + "/kontribusi/ekstensi#mulai-cepat",
  trouble: PLATFORM + "/kontribusi/ekstensi#pemecahan-masalah",
  download: PLATFORM + "/kontribusi/ekstensi#unduh",
  versions: PLATFORM + "/ekstensi/versi.json",
};
const VERSION = chrome.runtime.getManifest().version;
const $ = (s) => document.querySelector(s);
const view = $("#view");
const esc = (v) => String(v ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const fmtNum = (n) => (n >= 1000 ? (Math.round(n / 100) / 10).toLocaleString("id-ID") + " rb" : String(n));
const fmtDur = (ms) => { const s = Math.max(0, Math.round(ms / 1000)); return s >= 60 ? Math.floor(s / 60) + " mnt " + (s % 60) + " dtk" : s + " dtk"; };
const S = { tab: null, info: null, noScript: false, job: null, book: null, tab_: "main", selected: null, ver: null };

function toast(msg) {
  const t = $("#toast"); // role=status + aria-live: dibacakan pembaca layar
  t.textContent = msg; t.classList.add("show"); clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove("show"), 2200);
}
const DOT_LABEL = { "": "tidak aktif", on: "siap", busy: "sedang mengambil" };
function setHeader(sub, state) { $("#sub").textContent = sub; const d = $("#dot"); d.className = "dot " + (state || ""); d.setAttribute("aria-label", "Status: " + (DOT_LABEL[state || ""] || "")); }
function openPage(url) { chrome.tabs.create({ url }); window.close(); }
function send(msg, frameId = 0) {
  return new Promise((res) => {
    chrome.tabs.sendMessage(S.tab.id, msg, { frameId }, (r) => res(chrome.runtime.lastError ? { ok: false, error: chrome.runtime.lastError.message } : r || { ok: false }));
  });
}

async function getTab() {
  const p = new URLSearchParams(location.search).get("tabId"); // dipakai untuk pengujian
  if (p) return chrome.tabs.get(+p);
  const [t] = await chrome.tabs.query({ active: true, currentWindow: true });
  return t;
}
/* Buka halaman Library: pakai tab UT yang sudah ada bila ada, jika tidak buka tab baru. */
const LIBRARY_URL = "https://" + HOST + "/#/library";
async function openLibrary() {
  if (S.job && S.job.status === "running") return toast("Tunggu pengambilan selesai atau hentikan dulu");
  const tabs = await chrome.tabs.query({ url: "https://" + HOST + "/*" });
  const t = (S.tab && tabs.find((x) => x.id === S.tab.id)) || tabs[0];
  if (t) {
    await chrome.tabs.update(t.id, { url: LIBRARY_URL, active: true });
    await chrome.windows.update(t.windowId, { focused: true });
  } else {
    await chrome.tabs.create({ url: LIBRARY_URL });
  }
  window.close();
}
$("#lib").onclick = openLibrary;
async function loadBook(bookId) { const k = "utx_book_" + bookId; return (await chrome.storage.local.get(k))[k] || null; }

async function refresh() {
  S.tab = await getTab();
  const url = S.tab && S.tab.url ? new URL(S.tab.url) : null;
  S.info = null; S.noScript = false;
  if (url && url.hostname === HOST) {
    const r = await send({ type: "UTX_INFO" });
    if (r.ok) S.info = r.info; else S.noScript = true;
  }
  S.job = (await chrome.storage.local.get("utx_job")).utx_job || null;
  S.book = S.info && S.info.inReader ? await loadBook(S.info.bookId) : null;
  render();
}

function render() {
  document.querySelectorAll("#tabs [role=tab]").forEach((b) => { const on = b.dataset.tab === S.tab_; b.setAttribute("aria-selected", String(on)); b.tabIndex = on ? 0 : -1; if (on) view.setAttribute("aria-labelledby", b.id); });
  if (S.tab_ === "saved") return vSaved();
  if (S.tab_ === "kontrib") return vKontrib();
  if (S.tab_ === "help") return vHelp();
  const j = S.job;
  if (j && j.status === "running") return vProgress();
  if (j && j.status !== "running" && !j.seen && Date.now() - (j.finishedAt || 0) < 15 * 60000) return vDone();
  const url = S.tab && S.tab.url ? new URL(S.tab.url) : null;
  if (!url || url.hostname !== HOST) return vNotUT();
  if (S.noScript) return vReload();
  if (!S.info.inReader) return vLibrary();
  return vReader();
}

/* ---------- 1. bukan situs UT ---------- */
function vNotUT() {
  setHeader("Belum di Perpustakaan Digital UT", "");
  view.innerHTML = `<div class="card fade"><h2>Mulai dari Perpustakaan Digital UT</h2>
   <p class="mute">Ekstensi ini membaca modul yang Anda buka dengan akun mahasiswa Anda sendiri. Kata sandi tidak pernah diminta atau disimpan.</p>
   <ol class="steps"><li class="now">Buka Perpustakaan Digital UT dan login</li><li>Pilih buku, klik <b>Read</b></li><li>Klik ikon ekstensi ini, pilih modul</li></ol>
   <button class="btn pri block" id="open" style="margin-top:12px">Buka Library UT</button></div>`;
  $("#open").onclick = openLibrary;
}
/* ---------- 2. perlu muat ulang ---------- */
function vReload() {
  setHeader("Tab perlu dimuat ulang", "");
  view.innerHTML = `<div class="card fade"><h2>Muat ulang halaman sekali</h2>
   <p class="mute">Tab ini dibuka sebelum ekstensi terpasang, jadi ekstensi belum bisa membacanya.</p>
   <button class="btn pri block" id="rl">Muat ulang tab</button></div>`;
  $("#rl").onclick = async () => { await chrome.tabs.reload(S.tab.id); setTimeout(refresh, 2500); toast("Memuat ulang…"); };
}
/* ---------- 3. di rak buku / login ---------- */
function vLibrary() {
  const out = S.info.loggedOut;
  setHeader(out ? "Belum login" : "Di rak buku", "on");
  view.innerHTML = `<div class="card fade"><h2>${out ? "Login dulu ke akun mahasiswa" : "Buka bukunya di reader"}</h2>
   <ol class="steps"><li class="${out ? "now" : "done"}">Login ke Perpustakaan Digital UT</li><li class="${out ? "" : "now"}">Pilih buku, lalu klik tombol <b>Read</b></li><li>Klik ikon ekstensi ini lagi untuk memilih modul</li></ol>
   <p class="note">Tunggu sampai halaman pertama buku tampil sebelum membuka ekstensi.</p>
   <button class="btn pri block" id="golib" style="margin-top:10px">${out ? "Ke halaman login" : "Buka rak buku (Library)"}</button></div>`;
  $("#golib").onclick = out ? () => chrome.tabs.update(S.tab.id, { url: "https://" + HOST + "/" }).then(() => window.close()) : openLibrary;
}

/* ---------- 4. di dalam reader: pilih modul ---------- */
function vReader() {
  const I = S.info, saved = (S.book && S.book.modules) || {};
  setHeader(I.libCode + " · reader terbuka", "on");
  if (!I.modules.length) {
    view.innerHTML = `<div class="card fade"><h2>Daftar isi belum terbaca</h2><p class="mute">Buka panel <b>Chapters</b> di reader sekali, lalu klik tombol di bawah.</p>
     <button class="btn pri block" id="re">Periksa lagi</button></div>`;
    $("#re").onclick = refresh; return;
  }
  if (!S.selected) S.selected = new Set(I.modules.filter((m) => !saved[m.key] && m.key !== "0").map((m) => m.key));
  const sel = I.modules.filter((m) => S.selected.has(m.key));
  const pages = sel.reduce((n, m) => n + m.pages, 0);
  const totalPages = I.modules.reduce((n, m) => n + m.pages, 0);
  view.innerHTML = `<div class="card fade">
   <div class="book"><div class="cover">BMP</div><div><code>${esc(I.libCode)}</code><div class="mute small">${I.modules.filter((m) => m.key !== "0").length} modul · ${totalPages} halaman · ${Object.keys(saved).length} tersimpan</div></div></div>
   <div class="selbar" style="margin-top:12px"><b>Pilih modul</b><span><button class="link" id="all">Semua</button> · <button class="link" id="none">Kosongkan</button></span></div>
   <div class="mods">${I.modules.map((m) => { const s = saved[m.key];
     return `<label class="mod"><input type="checkbox" value="${esc(m.key)}" ${S.selected.has(m.key) ? "checked" : ""}>
      <div><div class="t">${esc(m.label)}</div><div class="s">${esc(m.title || "")}${m.title ? " · " : ""}${m.pages} hlm</div></div>
      ${s ? `<span class="chip ${s.missing > 2 ? "warn" : "ok"}">${s.missing > 2 ? "Sebagian" : "Tersimpan"} · ${fmtNum(s.words)} kata</span>` : `<span class="chip">Belum</span>`}</label>`; }).join("")}</div>
   <button class="btn pri block" id="go" ${sel.length ? "" : "disabled"}>Ambil ${sel.length} modul · ${pages} hlm</button>
   <p class="mute small" style="margin:8px 0 0;text-align:center">Perkiraan ${fmtDur(pages * 1300)}. Reader akan membalik halaman sendiri; jangan pindah tab sampai selesai.</p></div>
   <button class="btn block" id="other" style="margin-top:10px">Pilih buku lain di Library</button>
   <div class="card"><div class="row"><div><b>Halaman yang sedang dibuka</b><div class="mute small">Ambil teks satu halaman saja</div></div><span class="sp"></span><button class="btn" id="one">Ambil</button></div><div id="oneOut"></div></div>`;
  view.querySelectorAll(".mods input").forEach((c) => (c.onchange = () => { c.checked ? S.selected.add(c.value) : S.selected.delete(c.value); vReader(); }));
  $("#other").onclick = openLibrary;
  $("#all").onclick = () => { S.selected = new Set(I.modules.map((m) => m.key)); vReader(); };
  $("#none").onclick = () => { S.selected = new Set(); vReader(); };
  $("#go").onclick = async () => {
    $("#go").disabled = true; $("#go").textContent = "Memulai…";
    const r = await send({ type: "UTX_START", keys: [...S.selected] });
    if (!r.ok) { toast(r.error || "Gagal memulai"); return vReader(); }
    S.selected = null;
  };
  $("#one").onclick = async () => {
    const r = await send({ type: "UTX_PAGE" });
    $("#oneOut").innerHTML = r.ok && r.text ? `<textarea readonly style="margin-top:10px"></textarea><button class="btn block" id="cp1" style="margin-top:6px">Salin teks</button>` : `<p class="note">Teks halaman ini tidak terbaca. Mungkin halaman berisi gambar saja.</p>`;
    if (r.ok && r.text) { $("#oneOut textarea").value = r.text; $("#cp1").onclick = () => navigator.clipboard.writeText(r.text).then(() => toast("Teks disalin")); }
  };
}

/* ---------- 5. progres ---------- */
function vProgress() {
  const j = S.job;
  const pct = j.totalPages ? Math.floor((j.donePages / j.totalPages) * 100) : 0;
  const left = j.msPerPage ? j.msPerPage * (j.totalPages - j.donePages) : null;
  const C = 2 * Math.PI * 58;
  setHeader("Mengambil " + j.libCode + "…", "busy");
  const otherTab = S.info && S.info.inReader && S.info.bookId !== j.bookId;
  view.innerHTML = `<div class="card">
   <div class="ring" role="progressbar" aria-label="Progres pengambilan" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${pct}" aria-valuetext="${pct}%, ${j.donePages} dari ${j.totalPages} halaman"><svg viewBox="0 0 132 132" aria-hidden="true"><circle class="track" cx="66" cy="66" r="58" fill="none" stroke-width="10"/><circle class="val" cx="66" cy="66" r="58" fill="none" stroke-width="10" stroke-dasharray="${C}" stroke-dashoffset="${C * (1 - pct / 100)}"/></svg>
    <div class="num"><div><b>${pct}%</b><span>${j.donePages} / ${j.totalPages} hlm</span></div></div></div>
   <p class="now">${j.current ? `<b>${esc(j.current.label)} · halaman ${j.current.page} dari ${j.current.of}</b><span class="mute small">${esc(j.current.pageLabel)}</span>` : `<b>Menyiapkan…</b>`}</p>
   <div class="bar live"><i style="width:${pct}%"></i></div>
   <div class="stats"><div><b>${fmtNum(j.words)}</b><span>kata</span></div><div><b>${j.modules.filter((m) => m.state === "done").length}/${j.modules.length}</b><span>modul</span></div><div><b>${left != null ? fmtDur(left) : "–"}</b><span>sisa waktu</span></div></div>
   <div class="mlist">${j.modules.map((m) => { const p = m.total ? Math.floor((m.done / m.total) * 100) : 0;
     return `<div class="mrow ${m.state}"><span class="ic" aria-hidden="true">${m.state === "done" ? "✓" : ""}</span><span class="sr">${m.state === "done" ? "Selesai: " : m.state === "running" ? "Sedang diambil: " : "Antre: "}</span><span>${esc(m.label)}${m.missing ? ` <span class="mute small">(${m.missing} hlm kosong)</span>` : ""}</span><span class="mute small">${m.state === "waiting" ? "antre" : p + "%"}</span><div class="bar"><i style="width:${p}%"></i></div></div>`; }).join("")}</div>
   <p class="note">${otherTab ? "Pengambilan sedang berjalan di tab buku lain. " : ""}Popup ini boleh ditutup; progres tetap berjalan dan tampil di ikon ekstensi. Biarkan tab reader tetap aktif.</p>
   <button class="btn danger block" id="stop" style="margin-top:10px">Hentikan</button></div>`;
  $("#stop").onclick = async () => { await send({ type: "UTX_CANCEL" }); toast("Menghentikan setelah halaman ini…"); };
}

/* ---------- 6. selesai ---------- */
async function vDone() {
  const j = S.job, ok = j.status === "done";
  setHeader(ok ? "Selesai · " + j.libCode : "Dihentikan · " + j.libCode, "on");
  const book = await loadBook(j.bookId);
  const mods = j.modules.filter((m) => book && book.modules[m.key]);
  view.innerHTML = `<div class="card"><div class="ok-hero"><div class="big" aria-hidden="true">${ok ? "✓" : "!"}</div>
   <h2>${ok ? "Modul berhasil diambil" : j.status === "error" ? "Terjadi kesalahan" : "Pengambilan dihentikan"}</h2>
   <p class="mute small">${fmtNum(j.words)} kata dari ${j.donePages} halaman dalam ${fmtDur((j.finishedAt || Date.now()) - j.startedAt)}${j.error ? " · " + esc(j.error) : ""}</p></div>
   <div class="saved">${mods.map((m) => { const s = book.modules[m.key];
     return `<div class="srow"><div><b>${esc(m.label)}</b><div class="mute small">${fmtNum(s.words)} kata${s.missing ? ` · ${s.missing} hlm tanpa teks` : ""}</div></div><div class="acts"><button class="btn" data-dl="${esc(m.key)}">Unduh</button></div></div>`; }).join("") || `<p class="mute">Belum ada modul yang lengkap tersimpan.</p>`}</div>
   ${mods.length > 1 ? `<button class="btn pri block" id="dlall" style="margin-top:10px">Unduh semua (.md)</button>` : ""}
   <button class="btn block" id="back" style="margin-top:8px">Kembali ke daftar modul</button></div>
   ${mods.length ? nextSteps() : ""}`;
  bindNext();
  view.querySelectorAll("[data-dl]").forEach((b) => (b.onclick = () => download(book, [b.dataset.dl])));
  const da = $("#dlall"); if (da) da.onclick = () => download(book, mods.map((m) => m.key));
  $("#back").onclick = async () => { j.seen = true; await chrome.storage.local.set({ utx_job: j }); refresh(); };
}

/* ---------- tersimpan ---------- */
async function vSaved() {
  setHeader("Modul tersimpan", "");
  const all = await chrome.storage.local.get(null);
  const books = Object.entries(all).filter(([k]) => k.startsWith("utx_book_")).map(([, v]) => v);
  view.innerHTML = books.length ? books.map((b) => { const ks = Object.keys(b.modules).sort((a, c) => +a - +c);
    return `<div class="card fade"><div class="row"><code style="font-weight:600;color:var(--blue)">${esc(b.libCode)}</code><span class="sp"></span><button class="btn" data-all="${esc(b.bookId)}" style="min-height:32px;font-size:12px">Unduh semua</button></div>
     <div class="saved" style="margin-top:8px">${ks.map((k) => { const m = b.modules[k];
       return `<div class="srow"><div><b>${esc(m.label)}</b><div class="mute small">${fmtNum(m.words)} kata · ${new Date(m.savedAt).toLocaleDateString("id-ID")}</div></div><div class="acts"><button class="btn" data-b="${esc(b.bookId)}" data-k="${esc(k)}" data-act="copy">Salin</button><button class="btn" data-b="${esc(b.bookId)}" data-k="${esc(k)}" data-act="dl">Unduh</button><button class="btn danger" data-b="${esc(b.bookId)}" data-k="${esc(k)}" data-act="del" title="Hapus dari ekstensi" aria-label="Hapus ${esc(m.label)} dari ekstensi">✕</button></div></div>`; }).join("")}</div></div>`; }).join("")
    : `<div class="card fade"><h2>Belum ada modul</h2><p class="mute">Modul yang Anda ambil tersimpan di browser ini dan bisa diunduh sebagai file Markdown untuk bahan belajar.</p></div>`;
  view.querySelectorAll("[data-all]").forEach((b) => (b.onclick = async () => { const bk = await loadBook(b.dataset.all); download(bk, Object.keys(bk.modules).sort((a, c) => +a - +c)); }));
  view.querySelectorAll("[data-act]").forEach((b) => (b.onclick = async () => {
    const bk = await loadBook(b.dataset.b), k = b.dataset.k;
    if (b.dataset.act === "dl") download(bk, [k]);
    if (b.dataset.act === "copy") navigator.clipboard.writeText(toMd(bk, [k])).then(() => toast("Teks modul disalin"));
    if (b.dataset.act === "del") { if (b.dataset.armed) { delete bk.modules[k]; await chrome.storage.local.set({ ["utx_book_" + bk.bookId]: bk }); vSaved(); toast("Modul dihapus"); } else { b.dataset.armed = "1"; b.textContent = "Hapus?"; } }
  }));
}

function toMd(book, keys) {
  return keys.map((k) => { const m = book.modules[k];
    return `# ${book.libCode} — ${m.label}${m.title ? ": " + m.title : ""}\n\n` + m.pages.map((p) => `### ${p.label || "Bab " + p.ch}\n\n${p.text}`).join("\n\n");
  }).join("\n\n---\n\n");
}
function download(book, keys) {
  const blob = new Blob([toMd(book, keys)], { type: "text/markdown" });
  const a = document.createElement("a");
  a.href = URL.createObjectURL(blob);
  a.download = `${book.libCode}-${keys.length === 1 ? "modul-" + keys[0] : "modul-" + keys.join("-")}.md`;
  a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 2000); toast("File diunduh");
}

/* ---------- langkah berikut (setelah ekspor) ---------- */
function nextSteps() {
  return `<div class="card fade next"><h2>Langkah berikut</h2>
   <ol class="steps"><li>Tulis soal dengan kata-kata Anda sendiri, sertakan rujukan modul dan halaman</li><li>Impor sebagai draf di panel UO Simulator</li><li>Ajukan tinjauan</li></ol>
   <div class="two" style="margin-top:12px"><button class="btn pri" data-open="compose">Susun &amp; impor soal</button><button class="btn" data-open="guide">Baca panduan</button></div>
   <p class="note">Teks modul hanya bahan belajar Anda. Jangan unggah atau bagikan hasil ekspor.</p></div>`;
}
function bindNext() { view.querySelectorAll("[data-open]").forEach((b) => (b.onclick = () => openPage(LINKS[b.dataset.open]))); }

/* ---------- kontribusi ---------- */
function vKontrib() {
  setHeader("Kontribusi soal", "");
  view.innerHTML = `<div class="card fade"><h2>Kontribusi di UO Simulator</h2>
   <p class="mute small" style="margin-top:0">Status permohonan, poin, dan statistik soal Anda ada di dasbor kontribusi. Halaman dibuka di tab baru dan perlu login UO Simulator.</p>
   <div class="links">
    <button class="btn pri block" data-open="dashboard">Dasbor kontribusi</button>
    <button class="btn block" data-open="compose">Susun &amp; impor soal</button>
    <button class="btn block" data-open="guide">Panduan lengkap</button>
    <button class="btn block" data-open="download">Unduh versi terbaru</button>
   </div></div>${nextSteps()}`;
  bindNext();
}

/* ---------- bantuan ---------- */
function vHelp() {
  setHeader("Bantuan", "");
  const c = S.ver;
  view.innerHTML = `<div class="card fade"><div class="row"><div><b>Versi terpasang</b><div class="mute small" id="verline">${esc(VERSION)} · ${verText(c)}</div></div><span class="sp"></span><button class="btn" id="chk">Cek pembaruan</button></div></div>
   <div class="card"><h2>Mulai cepat</h2>
    <ol class="steps"><li>Login ke Perpustakaan Digital UT, buka buku BMP, klik <b>Read</b></li><li>Klik ikon ekstensi, pilih modul, lalu <b>Ambil</b></li><li>Unduh hasilnya, lalu susun soal dengan kata sendiri di UO Simulator</li></ol>
    <button class="btn block" data-open="quick" style="margin-top:10px">Panduan mulai cepat</button></div>
   <div class="card"><h2>Pemecahan masalah</h2>
    <dl class="faq">
     <dt>Progres berhenti atau reader tidak terbaca</dt><dd>Muat ulang tab reader, pastikan masih login, lalu ulangi. Jangan pindah tab selama proses.</dd>
     <dt>Daftar modul kosong</dt><dd>Buka panel <b>Chapters</b> di reader sekali, lalu buka ekstensi lagi.</dd>
     <dt>Versi ditarik atau ada versi baru</dt><dd>Unduh zip terbaru, timpa folder lama, lalu klik muat ulang (↻) di <code>chrome://extensions</code>.</dd>
    </dl>
    <button class="btn block" data-open="trouble">Pemecahan masalah lengkap</button>
    <details class="diag"><summary>Diagnostik untuk admin</summary><p class="mute small">Memeriksa apakah ekstensi dapat membaca setiap frame di tab ini. Hasilnya hanya di komputer Anda.</p><button class="btn block" id="scan">Periksa frame</button><div id="dout"></div></details></div>
   <div class="card"><h2>Lapor ke admin</h2><p class="mute small" style="margin-top:0">Sertakan versi ekstensi, versi Chrome, dan langkah yang Anda lakukan. Jangan kirim teks modul atau tangkapan layar halaman modul.</p>
    <div class="two"><button class="btn" id="cpinfo">Salin info versi</button><button class="btn" data-open="dashboard">Buka halaman kontribusi</button></div></div>`;
  bindNext();
  $("#chk").onclick = async () => { $("#chk").disabled = true; await checkUpdate(true); $("#chk").disabled = false; const v = $("#verline"); if (v) v.textContent = VERSION + " · " + verText(S.ver); toast(S.ver && S.ver.ok && !S.ver.stale ? "Pemeriksaan selesai" : "Tidak bisa memeriksa sekarang. Coba lagi nanti."); };
  $("#cpinfo").onclick = () => navigator.clipboard.writeText("UT Modul Loader " + VERSION + " · " + (navigator.userAgent.match(/Chrome\/[\d.]+/) || ["Chrome"])[0]).then(() => toast("Info versi disalin"));
  diagBind();
}

/* ---------- cek pembaruan (versi.json publik, tanpa identitas) ---------- */
const cmpVer = (a, b) => { const x = String(a).split(".").map(Number), y = String(b).split(".").map(Number); for (let i = 0; i < Math.max(x.length, y.length); i++) { const d = (x[i] || 0) - (y[i] || 0); if (d) return d > 0 ? 1 : -1; } return 0; };
function verText(c) {
  if (!c || !c.ok) return "status pembaruan belum diketahui";
  if ((c.revoked || []).includes(VERSION)) return "versi ini ditarik";
  return c.latest && cmpVer(c.latest, VERSION) > 0 ? "tersedia versi " + c.latest : "versi terbaru";
}
async function checkUpdate(force) {
  const cached = (await chrome.storage.local.get("utx_ver")).utx_ver;
  if (!force && cached && Date.now() - cached.at < 6 * 3600e3) { S.ver = cached; return paintUpdate(); }
  try {
    const ctl = new AbortController(); const tm = setTimeout(() => ctl.abort(), 5000);
    const r = await fetch(LINKS.versions, { cache: "no-store", credentials: "omit", signal: ctl.signal }); clearTimeout(tm);
    const d = await r.json();
    S.ver = { ok: true, stale: false, at: Date.now(), latest: String(d.latest || ""), revoked: (d.revoked || []).map(String) };
    await chrome.storage.local.set({ utx_ver: S.ver });
  } catch (e) { S.ver = cached ? { ...cached, stale: true } : { ok: false }; } // jaringan gagal: diam, pembacaan modul tidak terganggu
  paintUpdate();
}
function paintUpdate() {
  const box = $("#upd"), c = S.ver;
  if (!c || !c.ok) { box.innerHTML = ""; return; }
  if ((c.revoked || []).includes(VERSION)) {
    box.innerHTML = `<div class="upd bad" role="alert"><b>Versi ini ditarik, segera perbarui.</b><button class="btn" data-open="download">Unduh versi terbaru</button></div>`;
  } else if (c.latest && cmpVer(c.latest, VERSION) > 0) {
    box.innerHTML = `<div class="upd info" role="status"><span>Versi ${esc(c.latest)} tersedia.</span><button class="btn" data-open="download">Unduh</button></div>`;
  } else box.innerHTML = "";
  box.querySelectorAll("[data-open]").forEach((b) => (b.onclick = () => openPage(LINKS[b.dataset.open])));
}

/* ---------- diagnostik (untuk admin, di dalam Bantuan) ---------- */
function diagBind() {
  $("#scan").onclick = async () => {
    if (!S.tab || !S.tab.url || new URL(S.tab.url).hostname !== HOST) return toast("Buka tab Perpustakaan Digital UT dulu");
    const frames = await chrome.webNavigation.getAllFrames({ tabId: S.tab.id });
    const rows = await Promise.all(frames.map(async (f) => ({ f, r: await send({ type: "UTPOC_EXTRACT" }, f.frameId) })));
    $("#dout").innerHTML = `<table style="margin-top:10px"><thead><tr><th>#</th><th>Frame</th><th>Script</th><th>Kata</th></tr></thead><tbody>${rows.map(({ f, r }) => `<tr><td>${f.frameId}</td><td class="url" title="${esc(f.url)}">${esc(f.url)}</td><td class="${r.ok ? "yes" : "no"}">${r.ok ? "✓" : "✗"}</td><td>${r.ok && r.result.stats ? r.result.stats.words : "–"}</td></tr>`).join("")}</tbody></table>
     <button class="btn block" id="dj" style="margin-top:8px">Salin laporan JSON</button>`;
    $("#dj").onclick = () => navigator.clipboard.writeText(JSON.stringify(rows.map(({ f, r }) => ({ frameId: f.frameId, url: f.url, ok: r.ok, error: r.error, result: r.result && { ...r.result, text: (r.result.text || "").slice(0, 400) } })), null, 2)).then(() => toast("Laporan disalin"));
  };
}

/* Tab: klik, atau panah kiri/kanan/Home/End (pola WAI-ARIA tabs, aktivasi otomatis). */
const TABS = [...document.querySelectorAll("#tabs [role=tab]")];
TABS.forEach((b, i) => {
  b.onclick = () => { S.tab_ = b.dataset.tab; render(); };
  b.onkeydown = (e) => {
    const k = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: TABS.length - 1 }[e.key];
    if (k === undefined) return;
    e.preventDefault(); const n = TABS[(k + TABS.length) % TABS.length]; S.tab_ = n.dataset.tab; render(); n.focus();
  };
});
chrome.storage.onChanged.addListener((ch, area) => {
  if (area !== "local" || !ch.utx_job) return;
  const prev = S.job; S.job = ch.utx_job.newValue;
  if (S.tab_ !== "main") return;
  if (S.job && S.job.status === "running") vProgress();
  else if (prev && prev.status === "running") refresh();
});
refresh();
checkUpdate(false);
