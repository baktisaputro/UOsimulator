<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Sedang diperbarui · UO Simulator</title>
{{-- Dirender sekali saat "artisan down --render" (sebelum berkas aplikasi disalin), lalu disajikan tanpa framework.
     Jadi halaman ini harus mandiri: tanpa layout, sesi, database, atau aset eksternal. --}}
<style>
:root{color-scheme:light dark;--bg:#f3f5f9;--card:#fff;--ink:#141b2b;--mute:#5b6579}
@media (prefers-color-scheme: dark){:root{--bg:#0f1522;--card:#172033;--ink:#e7ecf5;--mute:#9aa6bd}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--bg);color:var(--ink);font:16px/1.55 "IBM Plex Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.c{max-width:440px;width:100%;border-radius:20px;padding:28px 24px;color:#fff;
  background:radial-gradient(120% 90% at 0% 0%,rgba(126,166,255,.38),rgba(126,166,255,0) 55%),linear-gradient(160deg,#1f4fb5 0%,#163f94 45%,#0d2560 100%);
  box-shadow:0 14px 32px rgba(13,37,96,.22)}
.m{display:inline-grid;grid-template-columns:repeat(2,10px);gap:4px;padding:7px;border-radius:9px;background:#fff;margin-bottom:16px}
.m i{width:10px;height:10px;border-radius:50%;border:2px solid #163f94}.m i.f{background:#163f94}.m i.y{background:#ffc928;border-color:#ffc928}
h1{font-size:22px;line-height:1.25;margin:0 0 8px}
p{margin:0 0 10px;color:#c9d6f5}
a{display:inline-flex;align-items:center;min-height:44px;margin-top:8px;padding:0 20px;border-radius:99px;background:linear-gradient(180deg,#ffd75a,#ffc928);color:#1b1b1b;font-weight:700;text-decoration:none;box-shadow:0 3px 0 #c99a00}
</style>
</head>
<body>
<main class="c">
  <span class="m" aria-hidden="true"><i class="f"></i><i></i><i></i><i class="y"></i></span>
  <h1>UO Simulator sedang diperbarui</h1>
  <p>Biasanya hanya beberapa detik. Halaman akan bisa dibuka lagi sebentar lagi.</p>
  <p>Simulasi yang sedang berjalan tetap tersimpan di perangkat Anda dan tersinkron setelah pembaruan selesai.</p>
  <a href="">Muat ulang</a>
</main>
</body>
</html>
