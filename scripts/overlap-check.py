#!/usr/bin/env python3
"""Pemeriksaan tumpang-tindih: tombol/tautan di elemen yang menempel atau melayang (header, bilah navigasi soal,
bilah progres) tidak boleh tertutup elemen lain di posisi gulir mana pun. Juga memeriksa konten terakhir halaman
tidak terkubur di bawah bilah bawah yang melayang.

Jalankan terhadap server lokal ber-UiCheckSeeder (lihat .github/workflows/ui.yml):
  UO_BASE=http://127.0.0.1:8189 python3 scripts/overlap-check.py
"""
import os, sys, time
from playwright.sync_api import sync_playwright

BASE = os.environ.get('UO_BASE', 'http://127.0.0.1:8189').rstrip('/')
EXE = os.environ.get('UO_CHROME') or None
SIZES = {'hp360': (360, 740), 'hp390': (390, 844), 'hp412': (412, 915), 'tablet': (768, 1024)}
problems = []

AUDIT = r"""() => {
  const out = [];
  const vis = e => { const s = getComputedStyle(e); const r = e.getBoundingClientRect();
    return s.visibility !== 'hidden' && s.display !== 'none' && r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < innerHeight };
  const floaters = [...document.querySelectorAll('body *')].filter(e => { const p = getComputedStyle(e).position; return (p === 'fixed' || p === 'sticky') && vis(e) });
  for (const f of floaters) {
    const fr = f.getBoundingClientRect();
    // sticky yang belum menempel: tidak sedang melayang, lewati
    if (getComputedStyle(f).position === 'sticky' && fr.top > 1 && fr.bottom < innerHeight - 1) continue;
    for (const t of f.querySelectorAll('button, a, [role=button], summary, input')) {
      if (!vis(t) || t.closest('details:not([open]) > :not(summary)')) continue;
      const r = t.getBoundingClientRect();
      // hanya bagian target yang ada di dalam kotak elemen melayang itu sendiri
      if (r.top < fr.top - 1 || r.bottom > fr.bottom + 1) continue;
      for (const [x, y] of [[r.left + r.width / 2, r.top + r.height / 2], [r.left + 4, r.top + 4], [r.right - 4, r.bottom - 4]]) {
        if (x < 0 || y < 0 || x >= innerWidth || y >= innerHeight) continue;
        const hit = document.elementFromPoint(x, y);
        if (hit && hit !== t && !t.contains(hit) && !(f.contains(hit) && hit.contains(t)) && !hit.closest('dialog[open]')) {
          const d = e => e.tagName.toLowerCase() + (e.id ? '#' + e.id : '') + (e.className && typeof e.className === 'string' ? '.' + e.className.trim().split(/\s+/).slice(0, 2).join('.') : '');
          out.push(`${d(t)} "${(t.innerText || t.getAttribute('aria-label') || '').trim().slice(0, 20)}" di ${d(f)} tertutup oleh ${d(hit)}`); break;
        }
      }
    }
  }
  // konten paling bawah harus bisa digulir keluar dari bawah bilah bawah yang melayang
  const bottomBars = floaters.filter(f => getComputedStyle(f).position === 'fixed' && Math.abs(f.getBoundingClientRect().bottom - innerHeight) < 2);
  if (bottomBars.length && innerHeight + scrollY >= document.documentElement.scrollHeight - 2) {
    const barTop = Math.min(...bottomBars.map(b => b.getBoundingClientRect().top));
    const els = [...document.querySelectorAll('main button, main a, main input, main p, main li')].filter(e => vis(e) && !bottomBars.some(b => b.contains(e)));
    const last = els.sort((a, b) => b.getBoundingClientRect().bottom - a.getBoundingClientRect().bottom)[0];
    if (last && last.getBoundingClientRect().bottom > barTop + 1) out.push(`konten terakhir (${last.tagName.toLowerCase()} "${(last.innerText || '').trim().slice(0, 24)}") terkubur di bawah bilah bawah`);
  }
  return out;
}"""

def scan(page, name, tag):
    seen = set()
    h = page.evaluate('document.documentElement.scrollHeight'); vh = page.viewport_size['height']
    for y in list(range(0, max(1, h - vh) + 1, max(120, vh // 3))) + [h]:
        page.evaluate(f'window.scrollTo(0,{y})'); page.wait_for_timeout(120)
        for m in page.evaluate(AUDIT):
            if m not in seen:
                seen.add(m); problems.append(f'{tag} {name} (gulir {y}px): {m}')
    page.evaluate('window.scrollTo(0,0)')

def register(page, email):
    page.goto(BASE + '/daftar'); page.fill('[name=name]', 'Mahasiswa Uji Dengan Nama Panjang')
    page.fill('[name=email]', email); page.fill('[name=password]', 'kata-sandi-uji-1'); page.fill('[name=password_confirmation]', 'kata-sandi-uji-1')
    page.check('[name=accept_tos]'); page.click('button.btn'); page.wait_for_load_state('networkidle')
    if page.url.endswith('/profil'):
        page.select_option('[name=program_id]', label='Ilmu Administrasi Bisnis'); page.select_option('[name=semester]', '5')
        page.click('button.btn:not(.ghost)'); page.wait_for_load_state('networkidle')
    for code in ('EKMA4483', 'FSAB4104'):
        if page.locator(f'text={code}').count(): page.check(f'text={code}')
    page.click('button.btn:not(.sm)'); page.wait_for_selector('[data-start]')

with sync_playwright() as pw:
    b = pw.chromium.launch(executable_path=EXE)
    for sz, (w, h) in SIZES.items():
        for scheme in ('light',):
            tag = f'{sz}'
            ctx = b.new_context(viewport={'width': w, 'height': h}, is_mobile=sz != 'tablet' or True, has_touch=True, color_scheme=scheme); p = ctx.new_page()
            p.goto(BASE + '/'); p.wait_for_selector('#q'); scan(p, 'beranda-tamu', tag)
            p.fill('#q', 'bisnis'); p.wait_for_selector('#res [role=option]'); scan(p, 'beranda-cari', tag); p.keyboard.press('Escape')
            p.goto(BASE + '/masuk'); scan(p, 'masuk', tag)
            register(p, f'ov-{sz}-{int(time.time()*1000)}@contoh.id'); scan(p, 'beranda', tag)
            for path in ('/mata-kuliah', '/profil', '/pemberitahuan', '/undang', '/pengaturan/kata-sandi', '/pengaturan/notifikasi', '/kontribusi'):
                p.goto(BASE + path); p.wait_for_load_state('networkidle'); scan(p, path, tag)
            p.goto(BASE + '/'); p.wait_for_selector('[data-start]'); p.click('[data-start="EKMA4483"]'); p.wait_for_selector('#go'); scan(p, 'pengaturan', tag)
            p.locator('[data-mode="ujian"]').click(); p.click('#go'); p.wait_for_selector('.qcard'); scan(p, 'ujian', tag)
            try:
                p.click('#next', timeout=5000); p.wait_for_timeout(400); scan(p, 'ujian-soal2', tag)
            except Exception:
                problems.append(f'{tag} ujian: tombol Berikutnya tidak bisa diketuk (tertutup elemen lain)'); p.evaluate("document.getElementById('next').click()")
            p.click('#submit'); p.wait_for_selector('#dlg[open]'); p.click('#dyes')
            p.wait_for_selector('#scoreN'); scan(p, 'hasil', tag)
            p.goto(BASE + '/'); p.wait_for_selector('[data-start]'); p.click('[data-start="EKMA4483"]'); p.wait_for_selector('#go')
            p.locator('[data-mode="belajar"]').click(); p.click('#go'); p.wait_for_selector('.qcard')
            if p.locator('.opt').count(): p.locator('.opt').first.click()
            p.wait_for_timeout(300); scan(p, 'belajar', tag)
            ctx.close()
    b.close()

if problems:
    print(f'GAGAL: {len(problems)} tumpang-tindih'); [print(' -', x) for x in problems]; sys.exit(1)
print('Tumpang-tindih lolos: tidak ada tombol melayang yang tertutup, konten terakhir tidak terkubur.')
