#!/usr/bin/env python3
"""Pagar mutu UI (PRD §4.13 C).

Membuka halaman kunci di dua ukuran HP dan satu laptop, mode terang dan gelap, lalu GAGAL bila ada:
galat JavaScript atau konsol, permintaan yang gagal (>= 400), konten meluap ke samping, atau
pelanggaran aksesibilitas axe-core (kontras, label, nama tombol/tautan, teks alternatif).
Tangkapan layar disimpan untuk ditinjau di pull request.

Variabel lingkungan: UO_BASE (bawaan http://localhost:8188), UO_AXE (path axe.min.js),
UO_SHOTS (folder tangkapan layar), UO_ADMIN_EMAIL / UO_ADMIN_PASS (akun admin uji).
"""
import os, sys, time, json
from playwright.sync_api import sync_playwright

BASE = os.environ.get('UO_BASE', 'http://localhost:8188').rstrip('/')
AXE = open(os.environ['UO_AXE']).read() if os.environ.get('UO_AXE') else None
SHOTS = os.environ.get('UO_SHOTS', 'ui-shots'); os.makedirs(SHOTS, exist_ok=True)
ADMIN = (os.environ.get('UO_ADMIN_EMAIL'), os.environ.get('UO_ADMIN_PASS'))
EXE = os.environ.get('UO_CHROME') or None
SIZES = {'hp360': (360, 640), 'hp390': (390, 844), 'laptop': (1280, 800)}
AXE_RULES = ['color-contrast', 'label', 'button-name', 'link-name', 'image-alt', 'aria-required-attr', 'aria-valid-attr-value', 'duplicate-id-aria']
problems = []

def check(page, name, tag):
    """Periksa halaman yang sedang terbuka; catat masalah dengan nama halaman + ukuran."""
    page.wait_for_timeout(700)  # biarkan animasi masuk selesai sebelum tangkapan dan kontras
    over = page.evaluate("""() => {const w = document.documentElement.clientWidth; const bad = [];
      for (const el of document.querySelectorAll('body *')) { const r = el.getBoundingClientRect();
        if (r.width && r.right > w + 1 && getComputedStyle(el).position !== 'fixed' && !el.closest('[data-scroll-x], .fi-ta-content, pre, table')) bad.push((el.className && el.className.baseVal === undefined ? el.tagName.toLowerCase() + '.' + String(el.className).split(' ')[0] : el.tagName.toLowerCase()) + ' (' + Math.round(r.right - w) + ' px)'); }
      return [...new Set(bad)].slice(0, 5) }""")
    if over: problems.append(f'{tag} {name}: meluap ke samping: {", ".join(over)}')
    if AXE:
        if not page.evaluate('() => !!window.axe'): page.add_script_tag(content=AXE)
        res = page.evaluate("rules => axe.run(document, {runOnly: {type: 'rule', values: rules}, resultTypes: ['violations']}).then(r => r.violations.map(v => ({id: v.id, n: v.nodes.length, ex: v.nodes.slice(0, 2).map(x => x.target.join(' ') + ' — ' + (x.failureSummary || '').split('\\n').slice(-1)[0])})))", AXE_RULES)
        for v in res: problems.append(f'{tag} {name}: axe {v["id"]} ({v["n"]} elemen) — ' + ' | '.join(v['ex']))
    page.screenshot(path=f'{SHOTS}/{tag}-{name}.png', full_page=True)

def level_badges(page, sel, name, tag):
    """Chip/label bertingkat (ok/mid/low) hanya muncul dengan riwayat tertentu, jadi tiap tingkat dipaksa satu per satu
    lalu kontrasnya diperiksa axe. Dulu chip nilai 'mid' di mode gelap hanya 1,91:1 dan lolos karena tak pernah tampil."""
    if not AXE or not page.locator(sel).count(): problems.append(f'{tag} {name}: {sel} tidak ditemukan'); return
    if not page.evaluate('() => !!window.axe'): page.add_script_tag(content=AXE)
    base = sel.lstrip('.')
    page.wait_for_timeout(700); page.evaluate('() => document.getAnimations().forEach(a => a.finish())')  # warna akhir, bukan di tengah animasi masuk
    for lv in ('ok', 'mid', 'low'):
        page.evaluate("([s, c]) => document.querySelectorAll(s).forEach(e => e.className = c)", [sel, f'{base} {lv}'])
        bad = page.evaluate("s => axe.run({include: [...document.querySelectorAll(s)].map(e => [e])}, {runOnly: ['color-contrast']}).then(r => r.violations.flatMap(v => v.nodes.map(n => (n.any[0] || {}).message || v.id)))", sel)
        for m in bad[:1]: problems.append(f'{tag} {name}: {sel}.{lv} kontras kurang — {m[:120]}')


def type_badges(page, tag):
    """Lencana jenis soal: warnanya tergantung jenis soal yang kebetulan keluar, jadi setiap kelas .t-* dipasang
    bergantian lalu kontrasnya diperiksa (dulu nomor di lencana Kombinasi pernyataan hanya 3,59:1).
    Nomor diisi '1+2' karena axe melewati teks satu karakter."""
    if not AXE or not page.locator('.tbadge').count(): return
    if not page.evaluate('() => !!window.axe'): page.add_script_tag(content=AXE)
    page.evaluate('() => document.getAnimations().forEach(a => a.finish())')
    kinds = page.evaluate("() => [...new Set([...document.styleSheets].flatMap(s => { try { return [...s.cssRules] } catch { return [] } }).flatMap(r => r.cssRules ? [...r.cssRules] : [r]).map(r => r.selectorText || '').filter(t => /^\\.t-[a-z]+$/.test(t)).map(t => t.slice(1)))]")
    for k in kinds:
        bad = page.evaluate("k => { const b = document.querySelector('.tbadge'); b.className = 'tbadge ' + k; const i = b.querySelector('i'); if (i) i.textContent = '1+2'; return axe.run(b, {runOnly: ['color-contrast']}).then(r => r.violations.flatMap(v => v.nodes.map(n => (n.any[0] || {}).message || v.id))) }", k)
        for m in bad[:1]: problems.append(f'{tag} ujian: lencana .{k} kontras kurang — {m[:120]}')
    if not kinds: problems.append(f'{tag} ujian: kelas jenis soal .t-* tidak ditemukan')


def watch(page, tag):
    page.on('pageerror', lambda e: problems.append(f'{tag} galat JS: {e}'))
    page.on('console', lambda m: m.type == 'error' and 'Failed to load resource' not in m.text and problems.append(f'{tag} konsol: {m.text[:200]}'))
    page.on('response', lambda r: r.status >= 400 and r.status not in (401, 419) and problems.append(f'{tag} HTTP {r.status} {r.url}'))

def register(page, email):
    page.goto(BASE + '/daftar'); page.fill('[name=name]', 'Mahasiswa Uji Dengan Nama Yang Cukup Panjang Sekali')
    page.fill('[name=email]', email); page.fill('[name=password]', 'rahasia123'); page.fill('[name=password_confirmation]', 'rahasia123')
    page.check('[name=accept_tos]'); page.click('button.btn'); page.wait_for_load_state('networkidle')
    if page.url.endswith('/profil'):
        page.select_option('[name=program_id]', label='Ilmu Administrasi Bisnis'); page.select_option('[name=semester]', '5')
        page.click('button.btn:not(.ghost)'); page.wait_for_load_state('networkidle')
    for code in ('EKMA4483', 'FSAB4104'):
        if page.locator(f'text={code}').count(): page.check(f'text={code}')
    page.click('button.btn:not(.sm)'); page.wait_for_selector('[data-start]')

with sync_playwright() as pw:
    b = pw.chromium.launch(executable_path=EXE)
    for scheme in ('light', 'dark'):
        for sz, (w, h) in SIZES.items():
            if scheme == 'dark' and sz == 'hp390': continue  # mode gelap: satu HP + laptop cukup
            tag = f'{sz}-{scheme}'
            ctx = b.new_context(viewport={'width': w, 'height': h}, color_scheme=scheme, is_mobile=sz != 'laptop', has_touch=sz != 'laptop')
            p = ctx.new_page(); watch(p, tag)
            p.goto(BASE + '/'); p.wait_for_selector('h1'); check(p, 'beranda-tamu', tag)
            p.fill('#q', 'bisnis'); p.wait_for_selector('#res [role=option]'); check(p, 'beranda-cari', tag)
            p.goto(BASE + '/masuk'); check(p, 'masuk', tag)
            p.goto(BASE + '/privasi-ekstensi'); check(p, 'privasi-ekstensi', tag)
            register(p, f'ui-{sz}-{scheme}-{int(time.time()*1000)}@contoh.id'); check(p, 'beranda', tag)
            p.goto(BASE + '/mata-kuliah'); check(p, 'mata-kuliah', tag)
            p.goto(BASE + '/pemberitahuan'); check(p, 'pemberitahuan', tag)
            p.goto(BASE + '/pengaturan/notifikasi'); check(p, 'pengaturan-notifikasi', tag)
            p.goto(BASE + '/undang'); check(p, 'undang', tag)
            p.goto(BASE + '/profil'); check(p, 'profil', tag)
            p.goto(BASE + '/pengaturan/kata-sandi'); check(p, 'kata-sandi', tag)
            p.goto(BASE + '/'); p.wait_for_selector('[data-start]'); p.click('[data-start="EKMA4483"]'); p.wait_for_selector('#go'); check(p, 'pengaturan', tag)
            p.locator('[data-mode="ujian"]').click(); p.fill('#n', '5'); p.dispatch_event('#n', 'input'); p.click('#go'); p.wait_for_selector('.qcard')
            if p.locator('.opt').count(): p.locator('.opt').first.click()
            p.click('#flag'); check(p, 'ujian', tag)
            type_badges(p, tag)
            p.click('#submit'); p.wait_for_selector('#dlg[open]'); check(p, 'kumpulkan', tag)
            p.click('#dyes'); p.wait_for_selector('#scoreN'); check(p, 'hasil', tag); level_badges(p, '.verdict', 'hasil', tag)
            p.goto(BASE + '/'); p.wait_for_selector('.chip-score'); level_badges(p, '.chip-score', 'beranda-riwayat', tag)
            ctx.close()
        if scheme == 'light':
            # Regresi pewaktu: setelah beberapa jawaban, "Waktu habis" muncul sekali dan bisa ditutup (dulu terbuka lagi tiap detik).
            tag = 'hp360-pewaktu'
            ctx = b.new_context(viewport={'width': 360, 'height': 740}, is_mobile=True, has_touch=True); p = ctx.new_page(); watch(p, tag)
            register(p, f'ui-pewaktu-{int(time.time()*1000)}@contoh.id'); p.wait_for_selector('#trialHome')
            p.clock.install(); p.reload(); p.click('#trialHome'); p.wait_for_selector('.qcard')
            for _ in range(3):
                if p.locator('.opt').count(): p.locator('.opt').first.click()
                p.click('#next')
            p.clock.run_for(5 * 60 * 1000 + 2000); p.wait_for_selector('#dlg[open]', timeout=5000)
            p.click('#dok'); p.clock.run_for(3000); p.wait_for_timeout(300)
            if p.evaluate("document.getElementById('dlg').open"): problems.append(f'{tag}: popup "Waktu habis" terbuka lagi setelah ditutup')
            if not p.locator('#scoreN').count(): problems.append(f'{tag}: hasil tidak tampil setelah waktu habis')
            ctx.close()
        if ADMIN[0]:
            tag = f'laptop-{scheme}'
            ctx = b.new_context(viewport={'width': 1280, 'height': 800}, color_scheme=scheme); p = ctx.new_page(); watch(p, tag)
            p.goto(BASE + '/masuk'); p.fill('[name=email]', ADMIN[0]); p.fill('[name=password]', ADMIN[1]); p.click('button.btn'); p.wait_for_load_state('networkidle')
            for path, name in (('/admin', 'admin-dasbor'), ('/admin/questions', 'admin-bank-soal'), ('/admin/courses', 'admin-mk'), ('/admin/pengumuman', 'admin-pengumuman'), ('/admin/pengumuman/create', 'admin-pengumuman-baru'), ('/admin/afiliasi-kode', 'admin-afiliasi-kode'), ('/admin/afiliasi-atribusi', 'admin-afiliasi-atribusi'), ('/admin/profile', 'admin-profil')):
                p.goto(BASE + path); p.wait_for_load_state('networkidle'); check(p, name, tag)
            ctx.close()
    b.close()

if problems:
    print(f'GAGAL: {len(problems)} masalah UI'); [print(' -', x) for x in problems]; sys.exit(1)
print('UI lolos: tanpa galat, tanpa luapan, tanpa pelanggaran aksesibilitas yang diperiksa.')
