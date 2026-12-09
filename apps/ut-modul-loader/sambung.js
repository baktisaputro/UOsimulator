/*
 * sambung.js — hanya aktif di halaman Sambungkan ekstensi UO Simulator (/kontribusi/sambungkan).
 * Menyimpan kunci sambungan yang diserahkan halaman itu, lalu memberi tahu halaman bahwa ekstensi tersambung.
 * Skrip ini tidak membaca halaman lain dan tidak mengirim apa pun.
 */
(function () {
  "use strict";
  const el = document.getElementById("uo-ext-token");
  if (!el) return;
  const token = el.dataset.token || "";
  if (!/^uoe_[A-Za-z0-9]{48}$/.test(token)) return;
  chrome.storage.local.set({ utx_link: { token, name: el.dataset.name || "", at: Date.now() } }, () => {
    el.remove();
    document.documentElement.dataset.uoExt = "ok";
    document.dispatchEvent(new CustomEvent("uo-ext-connected"));
  });
})();
