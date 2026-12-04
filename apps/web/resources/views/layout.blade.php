<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · UO Simulator</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{color-scheme:light dark;--bg:light-dark(#f3f5f9,#0f1522);--card:light-dark(#fff,#172033);--ink:light-dark(#141b2b,#e7ecf5);--mute:light-dark(#5b6579,#9aa6bd);
--line:light-dark(#dde2ec,#2a3550);--blue:light-dark(#163f94,#7ea6ff);--blueBg:light-dark(#163f94,#2b4fa8);--red:light-dark(#b3261e,#ff8a80);--redBg:light-dark(#fbe9e7,#3d1d1b);
--green:light-dark(#1d7a4c,#4cc58a);--greenBg:light-dark(#e3f4ea,#173a2a);--yellow:#ffc928}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 "IBM Plex Sans",system-ui,sans-serif}
.top{background:var(--blueBg);color:#fff;padding:12px max(4vw,16px);display:flex;align-items:center;gap:14px}
.top a{color:#fff;text-decoration:none;font-weight:700;font-size:18px}.top .sp{flex:1}.top form button{background:none;border:0;color:#fff;font:inherit;cursor:pointer;opacity:.9}
main{max-width:@yield('width', '440px');margin:40px auto;padding:0 16px}
h1{font-size:28px;line-height:1.15;margin:0 0 6px}.lead{color:var(--mute);margin:0 0 20px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px}
label{display:flex;flex-direction:column;gap:6px;font-weight:500;margin-bottom:14px}
input[type=email],input[type=password],input[type=text]{min-height:44px;border:1px solid var(--line);border-radius:10px;padding:8px 12px;background:var(--card);color:inherit;font:inherit}
.chk{flex-direction:row;align-items:center;gap:10px;font-weight:400}
.btn{min-height:44px;padding:10px 18px;border-radius:10px;border:1px solid var(--blueBg);background:var(--blueBg);color:#fff;font:inherit;font-weight:500;cursor:pointer;width:100%}
:focus-visible{outline:3px solid var(--yellow);outline-offset:2px}
.err{background:var(--redBg);color:var(--red);border-radius:10px;padding:10px 14px;margin-bottom:14px}
.ok{background:var(--greenBg);color:var(--green);border-radius:10px;padding:10px 14px;margin-bottom:14px}
.note{color:var(--mute);font-size:14px}a{color:var(--blue)}
</style>
</head>
<body>
<header class="top"><a href="/">UO Simulator</a><span class="sp"></span>
@auth<form method="post" action="/keluar">@csrf<button>Keluar</button></form>@endauth
</header>
<main>
@if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
@if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
@yield('content')
</main>
</body>
</html>
