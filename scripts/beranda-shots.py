#!/usr/bin/env python3
"""Tangkapan layar asli untuk beranda publik (PRD §4.14 C5): layar simulasi dan halaman hasil di HP 360 px.

Jalankan terhadap server lokal yang memakai UiCheckSeeder (lihat .github/workflows/ui.yml), lalu commit hasilnya:
  UO_BASE=http://127.0.0.1:8189 python3 scripts/beranda-shots.py
Keluaran: apps/web/public/img/beranda/{simulasi,hasil}.webp
"""
import io, json, os, time
from pathlib import Path
from PIL import Image
from playwright.sync_api import sync_playwright

BASE = os.environ.get('UO_BASE', 'http://127.0.0.1:8189').rstrip('/')
EXE = os.environ.get('UO_CHROME') or None
OUT = Path(__file__).resolve().parent.parent / 'apps/web/public/img/beranda'
OUT.mkdir(parents=True, exist_ok=True)

def save(page, name):
    img = Image.open(io.BytesIO(page.screenshot())).convert('RGB')
    img.save(OUT / f'{name}.webp', 'WEBP', quality=74, method=6)
    print(f'{name}.webp  {img.width}x{img.height}  {(OUT / f"{name}.webp").stat().st_size // 1024} KB')

with sync_playwright() as pw:
    b = pw.chromium.launch(executable_path=EXE)
    c = b.new_context(viewport={'width': 360, 'height': 740}, device_scale_factor=1.5, is_mobile=True, has_touch=True, color_scheme='light')
    p = c.new_page()
    p.goto(BASE + '/daftar'); p.fill('[name=name]', 'Mahasiswa'); p.fill('[name=email]', f'tangkapan{int(time.time())}@contoh.id')
    p.fill('[name=password]', 'kata-sandi-tangkapan'); p.fill('[name=password_confirmation]', 'kata-sandi-tangkapan')
    p.check('[name=accept_tos]'); p.click('button.btn'); p.wait_for_load_state('networkidle')
    if p.url.endswith('/profil'):
        p.select_option('[name=program_id]', label='Ilmu Administrasi Bisnis'); p.select_option('[name=semester]', '5')
        p.click('button.btn:not(.ghost)'); p.wait_for_load_state('networkidle')
    if p.locator('text=EKMA4483').count(): p.check('text=EKMA4483')
    p.click('button.btn:not(.sm)'); p.wait_for_selector('[data-start]')
    p.evaluate("document.getElementById('uofont').media='all'"); p.wait_for_timeout(600)
    p.click('[data-start="EKMA4483"]'); p.wait_for_selector('#go')
    p.locator('[data-mode="ujian"]').click(); p.fill('#n', '10'); p.dispatch_event('#n', 'input'); p.click('#go'); p.wait_for_selector('.qcard')
    # Isi lembar jawaban seperti mahasiswa sungguhan: sebagian besar benar (kunci dari bank benih), satu salah, satu ragu-ragu.
    bank = json.load(open(Path(__file__).resolve().parent.parent / 'apps/web/database/seeders/banks/ekma4483.json'))['questions']
    def answer(right):
        text = p.inner_text('.qcard')
        q = next((x for x in bank if (x.get('q') or x.get('stmt') or '#') in text), None)
        if not q or q['type'] == 'essay' or not p.locator('.opt').count(): return None
        keys = q['ans'] if isinstance(q['ans'], list) else [q['ans']]
        if not right: keys = [next(i for i in range(p.locator('.opt').count()) if i not in keys)]
        for k in keys: p.click(f'.opt[data-o="{k}"]')
        return q['type']
    shot = False
    for i in range(10):
        t = answer(i != 4)
        if i == 5: p.click('#flag')
        # soal pilihan ganda biasa paling mudah dikenali di tangkapan layar
        if not shot and i >= 2 and (t == 'single' or i == 8): p.wait_for_timeout(300); p.evaluate('window.scrollTo(0,0)'); save(p, 'simulasi'); shot = True
        if i < 9: p.click('#next')
    p.click('#submit'); p.wait_for_selector('#dlg[open]'); p.click('#dyes'); p.wait_for_selector('#scoreN')
    p.wait_for_timeout(1200); p.evaluate('window.scrollTo(0,0)'); save(p, 'hasil')
    b.close()
