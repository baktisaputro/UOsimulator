/*
 * content.js — berjalan di setiap frame yang cocok (termasuk about:srcdoc
 * berkat match_origin_as_fallback). Hanya menjawab permintaan dari popup.
 */
(function () {
  "use strict";
  if (globalThis.__UTPOC_CONTENT_LOADED__) return;
  globalThis.__UTPOC_CONTENT_LOADED__ = true;

  chrome.runtime.onMessage.addListener((msg, _sender, sendResponse) => {
    if (!msg || msg.type !== "UTPOC_EXTRACT") return;
    try {
      sendResponse({ ok: true, result: globalThis.UTPOC_extract(window) });
    } catch (e) {
      sendResponse({ ok: false, error: String(e && e.message || e), href: location.href });
    }
  });
})();
