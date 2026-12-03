/*
 * extractor.js — mengambil teks yang SUDAH tampil di DOM reader.
 * Dipakai bersama oleh content script (ekstensi) dan tools/headless-test.mjs.
 * Tidak membaca cookie/token, tidak memanggil jaringan, tidak menyentuh backend.
 */
(function () {
  "use strict";

  const SKIP_TAGS = new Set(["SCRIPT", "STYLE", "NOSCRIPT", "TEMPLATE", "SVG", "CANVAS", "IFRAME"]);
  const BLOCK_TAGS = new Set([
    "P", "DIV", "SECTION", "ARTICLE", "HEADER", "FOOTER", "ASIDE", "NAV", "MAIN",
    "H1", "H2", "H3", "H4", "H5", "H6", "LI", "UL", "OL", "DL", "DT", "DD",
    "BLOCKQUOTE", "PRE", "FIGURE", "FIGCAPTION", "TR", "TABLE", "BR", "HR"
  ]);
  const CONTAINER_SELECTORS = ["#epubContainer", ".epubContainer", "[id*='epubContainer']"];

  function isHidden(el, win) {
    try {
      const cs = win.getComputedStyle(el);
      return cs.display === "none" || cs.visibility === "hidden";
    } catch (_) {
      return false;
    }
  }

  function tableToText(table, win) {
    const rows = [];
    for (const tr of table.querySelectorAll("tr")) {
      const cells = [...tr.children]
        .filter((c) => c.tagName === "TD" || c.tagName === "TH")
        .map((c) => normalize(walk(c, win)).replace(/\n+/g, " "));
      if (cells.some(Boolean)) rows.push("| " + cells.join(" | ") + " |");
    }
    return rows.length ? "\n[TABEL]\n" + rows.join("\n") + "\n[/TABEL]\n" : "";
  }

  function walk(node, win) {
    let out = "";
    for (const child of node.childNodes) {
      if (child.nodeType === 3) {
        out += child.nodeValue;
        continue;
      }
      if (child.nodeType !== 1) continue;
      const tag = child.tagName.toUpperCase();
      if (SKIP_TAGS.has(tag) || isHidden(child, win)) continue;
      if (tag === "IMG") {
        const alt = (child.getAttribute("alt") || "").trim();
        out += alt ? `\n[Gambar: ${alt}]\n` : "\n[Gambar tanpa teks alternatif]\n";
        continue;
      }
      if (tag === "TABLE") {
        out += tableToText(child, win);
        continue;
      }
      if (/^H[1-6]$/.test(tag)) {
        out += `\n${"#".repeat(Number(tag[1]))} ${normalize(walk(child, win))}\n`;
        continue;
      }
      if (tag === "LI") {
        out += `\n- ${normalize(walk(child, win))}\n`;
        continue;
      }
      const inner = walk(child, win);
      out += BLOCK_TAGS.has(tag) ? `\n${inner}\n` : inner;
    }
    return out;
  }

  function normalize(text) {
    return text
      .replace(/ /g, " ")
      .replace(/[ \t]+/g, " ")
      .replace(/ *\n */g, "\n")
      .replace(/\n{3,}/g, "\n\n")
      .trim();
  }

  // Apakah frame ini terlihat di viewport induknya? (hanya bisa dicek untuk frame same-origin/srcdoc)
  function frameVisibility(win) {
    if (win === win.top) return { isTop: true, visible: true };
    try {
      const fe = win.frameElement;
      if (!fe) return { isTop: false, visible: null, note: "frameElement tidak dapat diakses" };
      const pw = fe.ownerDocument.defaultView;
      const r = fe.getBoundingClientRect();
      const inView = r.width > 0 && r.height > 0 && r.right > 0 && r.bottom > 0 &&
        r.left < pw.innerWidth && r.top < pw.innerHeight;
      const siblings = [...fe.ownerDocument.querySelectorAll("iframe")];
      return {
        isTop: false,
        visible: inView && !isHidden(fe, pw),
        rect: { left: Math.round(r.left), top: Math.round(r.top), width: Math.round(r.width), height: Math.round(r.height) },
        indexInParent: siblings.indexOf(fe),
        frameId: fe.id || null,
        frameClass: fe.className || null
      };
    } catch (e) {
      return { isTop: false, visible: null, note: "cross-origin: " + e.name };
    }
  }

  function extract(win) {
    win = win || window;
    const doc = win.document;
    let root = null;
    let rootSelector = null;
    for (const sel of CONTAINER_SELECTORS) {
      root = doc.querySelector(sel);
      if (root) { rootSelector = sel; break; }
    }
    const isSrcdoc = win.location.href === "about:srcdoc";
    if (!root && isSrcdoc && doc.body) { root = doc.body; rootSelector = "body (srcdoc)"; }

    const base = {
      href: win.location.href,
      title: doc.title || null,
      isSrcdoc,
      readerDetected: !!root,
      rootSelector,
      visibility: frameVisibility(win),
      nestedIframes: doc.querySelectorAll("iframe").length,
      timestamp: new Date().toISOString()
    };
    if (!root) return { ...base, text: "", stats: null };

    const text = normalize(walk(root, win));
    return {
      ...base,
      text,
      stats: {
        chars: text.length,
        words: text ? text.split(/\s+/).length : 0,
        headings: root.querySelectorAll("h1,h2,h3,h4,h5,h6").length,
        tables: root.querySelectorAll("table").length,
        images: root.querySelectorAll("img").length,
        imagesWithoutAlt: [...root.querySelectorAll("img")].filter((i) => !(i.getAttribute("alt") || "").trim()).length,
        svgOrCanvas: root.querySelectorAll("svg,canvas").length,
        formInputs: root.querySelectorAll("input,select,textarea").length
      }
    };
  }

  globalThis.UTPOC_extract = extract;
})();
