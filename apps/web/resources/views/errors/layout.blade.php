<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('title') · UO Simulator</title>
{{-- Halaman galat harus mandiri: tanpa layout situs, sesi, database, atau aset eksternal, agar tetap tampil saat
     bagian lain aplikasi bermasalah. Gaya mengikuti 503.blade.php (kartu biru tua, aksi utama kuning). --}}
<style>
:root{color-scheme:light dark;--bg:#f3f5f9;--ink:#141b2b}
@media (prefers-color-scheme: dark){:root{--bg:#0f1522;--ink:#e7ecf5}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--bg);color:var(--ink);font:16px/1.55 "IBM Plex Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.c{max-width:440px;width:100%;border-radius:20px;padding:28px 24px;color:#fff;background:linear-gradient(160deg,#1f4fb5 0%,#163f94 45%,#0d2560 100%);box-shadow:0 14px 32px rgba(13,37,96,.22)}
.m{display:inline-grid;grid-template-columns:repeat(2,10px);gap:4px;padding:7px;border-radius:9px;background:#fff;margin-bottom:16px}
.m i{width:10px;height:10px;border-radius:50%;border:2px solid #163f94}.m i.f{background:#163f94}.m i.y{background:#ffc928;border-color:#ffc928}
.k{margin:0 0 4px;font-size:14px;color:#c9d6f5}
h1{font-size:22px;line-height:1.25;margin:0 0 8px}
p{margin:0 0 10px;color:#dbe4fa}
.a{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
.a a{display:inline-flex;align-items:center;min-height:44px;padding:0 20px;border-radius:99px;font-weight:700;text-decoration:none;cursor:pointer}
.a a.p{background:#ffc928;color:#1b1b1b;box-shadow:0 3px 0 #c99a00}
.a a.s{color:#fff;border:2px solid rgba(255,255,255,.7)}
.a a:hover{filter:brightness(1.06)}.a a:active{transform:translateY(1px)}
.a a:focus-visible{outline:3px solid #fff;outline-offset:3px}
</style>
</head>
<body>
<main class="c">
  <span class="m" aria-hidden="true"><i class="f"></i><i></i><i></i><i class="y"></i></span>
  <p class="k">Kode galat @yield('code')</p>
  <h1>@yield('heading')</h1>
  @yield('body')
  <div class="a">@yield('actions')</div>
</main>
</body>
</html>
