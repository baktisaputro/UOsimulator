<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · UO Simulator</title>
<!-- Font IBM Plex (OFL) dari server sendiri; tanpa koneksi ke host lain. -->
<style id="uofont" media="print">@font-face{font-family:"IBM Plex Sans";font-style:normal;font-weight:400 700;font-display:swap;src:url(/fonts/plex-sans-v23.woff2) format("woff2")}</style>
<!-- Font baru diaktifkan setelah halaman selesai dimuat: di koneksi lambat font 45 KB tidak berebut bandwidth dengan HTML. Sampai itu, font sistem. -->
<script>addEventListener('load',function(){document.getElementById('uofont').media='all'})</script>
<!-- Halaman ini hampir selalu dilewati sebelum beranda simulator: ambil skrip & CSS simulator (berversi, disimpan selamanya)
     di latar setelah halaman selesai dimuat, kecuali mode hemat data/2G. Beranda pertama setelah masuk jadi tanpa unduhan besar. -->
<script>addEventListener('load',function(){var c=navigator.connection;if(c&&(c.saveData||/2g/.test(c.effectiveType||'')))return;
setTimeout(function(){@json(\App\Http\Controllers\SimulatorController::assetUrls()).forEach(function(u){try{fetch(u,{credentials:'same-origin'})['catch'](function(){})}catch(e){}})},1500)})</script>
<style>
:root{color-scheme:light dark;--bg:#f3f5f9;--card:#fff;--ink:#141b2b;--mute:#5b6579;
--line:#dde2ec;--blue:#163f94;--blueBg:#163f94;--red:#b3261e;--redBg:#fbe9e7;
--green:#1d7a4c;--greenBg:#e3f4ea;--yellow:#ffc928}
[hidden]{display:none!important}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 "IBM Plex Sans",system-ui,sans-serif}
.top{background:var(--blueBg);color:#fff;padding:12px max(4vw,16px);display:flex;align-items:center;gap:14px}
/* Header melayang, sama dengan simulator: latar agak tembus + blur, bayangan tipis setelah digulir. */
.top{position:sticky;top:0;z-index:30;min-height:60px;padding-top:max(10px,env(safe-area-inset-top));padding-bottom:10px;background:rgba(22,63,148,.94);-webkit-backdrop-filter:saturate(160%) blur(12px);backdrop-filter:saturate(160%) blur(12px);transition:box-shadow .2s ease}

.top a.brand{display:inline-flex;align-items:center;gap:10px}
.mark{width:28px;height:28px;flex:none;border-radius:8px;background:#fff;display:inline-grid;grid-template-columns:repeat(2,8px);gap:3px;place-content:center;vertical-align:middle}
.mark i{width:8px;height:8px;border-radius:50%;border:1.6px solid #163f94}.mark i.f{background:#163f94}.mark i.y{background:#ffc928;border-color:#ffc928}
body.scrolled .top{box-shadow:0 1px 0 rgba(255,255,255,.08),0 8px 24px rgba(8,20,60,.22)}
html{scroll-padding-top:76px}
.menu{position:relative}.menu summary{list-style:none;display:flex;align-items:center;gap:8px;cursor:pointer;padding:6px 10px 6px 6px;border-radius:99px;background:rgba(255,255,255,.12);min-height:44px;min-width:44px}
.menu summary::-webkit-details-marker{display:none}
.menu .av{width:32px;height:32px;border-radius:50%;background:var(--yellow);color:#1b1b1b;display:grid;place-items:center;font-weight:700}
.menu .nm{font-size:15px;max-width:14ch;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.menu .dd{position:absolute;right:0;top:calc(100% + 8px);background:var(--card);color:var(--ink);border:1px solid var(--line);border-radius:14px;padding:6px;min-width:220px;box-shadow:0 14px 34px rgba(10,20,50,.18);display:grid}
.top .menu .dd a,.top .menu .dd button{display:block;text-align:left;padding:10px 12px;border-radius:10px;color:inherit;text-decoration:none;background:none;border:0;font:inherit;font-size:15px;font-weight:400;opacity:1;cursor:pointer;width:100%}
.top .menu .dd a:hover,.top .menu .dd button:hover{background:var(--bg)}
.menu .dd hr{border:0;border-top:1px solid var(--line);margin:4px 6px}
.menu .dd .only-hp{display:none}
.top a{color:#fff;text-decoration:none;font-weight:700;font-size:18px}.top .sp{flex:1}.top form button{background:none;border:0;color:#fff;font:inherit;cursor:pointer;opacity:.9}
main{max-width:@yield('width', '440px');margin:40px auto;padding:0 16px}
h1{font-size:28px;line-height:1.15;margin:0 0 6px}.lead{color:var(--mute);margin:0 0 20px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px}
label{display:flex;flex-direction:column;gap:6px;font-weight:500;margin-bottom:14px}
input[type=email],input[type=password],input[type=text],input[type=tel]{min-height:44px;border:1px solid var(--line);border-radius:10px;padding:8px 12px;background:var(--card);color:inherit;font:inherit}
.chk{flex-direction:row;align-items:center;gap:10px;font-weight:400}
.btn{min-height:44px;padding:10px 18px;border-radius:10px;border:1px solid var(--blueBg);background:var(--blueBg);color:#fff;font:inherit;font-weight:500;cursor:pointer;width:100%}
:focus-visible{outline:3px solid var(--yellow);outline-offset:2px}
.err{background:var(--redBg);color:var(--red);border-radius:10px;padding:10px 14px;margin-bottom:14px}
.ok{background:var(--greenBg);color:var(--green);border-radius:10px;padding:10px 14px;margin-bottom:14px}
.note{color:var(--mute);font-size:14px}a{color:var(--blue)}
.top .nv{display:flex;gap:14px}.top .nv a{font-size:15px;font-weight:500;opacity:.9}
select{min-height:44px;border:1px solid var(--line);border-radius:10px;padding:8px 12px;background:var(--card);color:inherit;font:inherit}
.btn.ghost{background:var(--card);color:var(--ink);border-color:var(--line)}
.btn.sm{width:auto;min-height:36px;padding:6px 12px;font-size:14px}
.grp{margin:22px 0 8px;font-size:15px;color:var(--mute);font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.row{display:flex;gap:10px;align-items:center;padding:12px 0;border-bottom:1px solid var(--line)}.row:last-child{border-bottom:0}
.row{flex-wrap:wrap}.row .t{flex:1 1 240px;overflow-wrap:anywhere}.row .chk{margin:0} /* nama MK panjang: aksi turun ke bawah, bukan memeras teks */
.notice{background:#fff4cc;border:1px solid var(--yellow);border-radius:12px;padding:14px 16px;margin-bottom:16px;color:#1b1b1b}
.notice a{color:#163f94}
@media (prefers-color-scheme: dark){.notice{background:#2e2810;border-color:#8a6d1a;color:var(--ink)}.notice a{color:var(--blue)}}
.search{width:100%;min-height:44px;border:1px solid var(--line);border-radius:10px;padding:8px 12px;background:var(--card);color:inherit;font:inherit;margin-bottom:6px}
.btns{display:flex;gap:10px;flex-wrap:wrap}.btns .btn{flex:1}@media (max-width:480px){.btns .btn{flex:1 1 100%}}
.h2{font-size:18px;margin:0 0 10px}.plain{margin:0;padding-left:18px}.plain li{margin:4px 0}.conn{list-style:none;padding:0}.conn li{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:8px 0;border-top:1px solid var(--line)}.conn li:first-child{border-top:0}
.pick{max-height:300px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:4px 12px;margin-bottom:18px}.pick .chk{margin:0;padding:8px 0;border-bottom:1px solid var(--line)}.pick .chk:last-child{border-bottom:0}
.chk input{width:20px;height:20px;flex:none;margin-top:2px}.chk{align-items:flex-start}
.doc{margin:14px 0;line-height:1.6}.doc summary{cursor:pointer;font-weight:600;color:var(--blue)}.doc h1{font-size:22px;margin:24px 0 8px}.doc h2{font-size:19px;margin:22px 0 8px}.doc h3{font-size:16px;margin:18px 0 6px}
.doc code{font-size:13px;background:var(--bg);padding:1px 5px;border-radius:5px;overflow-wrap:anywhere}.hash{font-size:13px;background:var(--bg);padding:1px 5px;border-radius:5px;word-break:break-all}.doc pre{background:var(--bg);padding:12px;border-radius:10px;overflow:auto}.doc pre code{padding:0}
.doc li{margin:4px 0}.guide{margin-top:28px}
.tag{display:inline-block;font-size:12px;font-weight:600;padding:2px 8px;border-radius:99px;background:var(--greenBg);color:var(--green);vertical-align:middle}.tag.bad{background:var(--redBg);color:var(--red)}
.legal{max-height:320px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:4px 14px;margin:8px 0 14px;font-size:14.5px;line-height:1.55;background:var(--bg)}.legal h1{font-size:18px}.legal h2{font-size:16px;margin:14px 0 6px}
.lbl{font-weight:500;margin:4px 0 6px}.sect{font-size:20px;margin:30px 0 8px}main .card+.card,main .notice+.card,main .card+form.card{margin-top:16px}
.opps .row{gap:12px}.opps .row:first-child{padding-top:0}
.notice-row{display:flex;gap:10px;align-items:flex-start}.notice-row>div{flex:1}.notice-row .x{background:none;border:0;font-size:22px;line-height:1;color:inherit;cursor:pointer;padding:0 4px}
.linkbtn{background:none;border:0;padding:0;color:var(--blue);text-decoration:underline;font:inherit;cursor:pointer}.consent{margin-top:16px}
.bal{display:flex;gap:12px;margin-bottom:12px}.bal div{flex:1;background:var(--bg);border-radius:12px;padding:12px 14px}.bal b{display:block;font-size:28px;line-height:1.1}.bal span{color:var(--mute);font-size:14px}
.hist summary{cursor:pointer;font-weight:600;color:var(--blue);margin-top:6px}.ledger{list-style:none;padding:0;margin-top:8px}
.ledger li{display:flex;gap:12px;align-items:flex-start;padding:10px 0;border-bottom:1px solid var(--line);margin:0}.ledger li:last-child{border-bottom:0}
.ledger .d{font-weight:700;min-width:44px;color:var(--green)}.ledger .d.neg{color:var(--red)}.ledger .w{flex:1}.ledger li>.note{text-align:right;font-size:13px}
.top .bell{position:relative;display:inline-flex;padding:6px;font-size:15px}.bell .bc{position:absolute;top:-2px;right:-4px;background:var(--yellow);color:#1b1b1b;border-radius:99px;font-size:11px;font-weight:700;min-width:18px;height:18px;line-height:18px;text-align:center;padding:0 4px}
.nt.rd{opacity:.8}.nt .btns{flex:none}
.code-big{font-size:26px;letter-spacing:.06em;font-family:ui-monospace,monospace}
input[readonly]{background:var(--bg)}
.toc{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin:18px 0}.toc ul{margin:6px 0 0;padding-left:0;list-style:none}.toc li{margin:3px 0}
.doc h2[id]{scroll-margin-top:16px}
a.btn{display:inline-flex;align-items:center;justify-content:center;text-decoration:none}
@media(max-width:640px){.top .nv{display:none}.menu .nm{display:none}.menu summary{padding-right:6px}.menu .dd .only-hp{display:block}}
/* mode gelap: @media alih-alih light-dark() agar jalan di browser lama */
@media (prefers-color-scheme: dark){.top{background:rgba(31,58,128,.92)}}
@media (prefers-color-scheme: dark){:root{--bg:#0f1522;--card:#172033;--ink:#e7ecf5;--mute:#9aa6bd;--line:#2a3550;--blue:#7ea6ff;--blueBg:#2b4fa8;--red:#ff8a80;--redBg:#3d1d1b;--green:#4cc58a;--greenBg:#173a2a}}
/* Satu sistem visual dengan simulator (apps/uo-simulator/index.html): tombol bertepi 3D, kartu, judul, header, kontrol. */
:root{--press:#0c2a66}
.btn{font-weight:600;border-radius:12px;box-shadow:0 4px 0 var(--press)}
.btn.ghost{box-shadow:0 3px 0 var(--line)}
.btn:not(:disabled):active{transform:translateY(2px);box-shadow:0 2px 0 var(--press)}
.btn.ghost:not(:disabled):active{box-shadow:0 1px 0 var(--line)}
@media (prefers-reduced-motion: reduce){.btn:not(:disabled):active{transform:none}}
.card{border-radius:16px;padding:18px}
main>h1,main>div>h1,main>section>h1{font-size:clamp(28px,3.2vw,36px);line-height:1.12}
main{margin-top:24px}
main h2{font-size:21px}
.card h2{font-size:19px}
.chk input{width:20px;height:20px;accent-color:var(--blueBg)}
.top a.brand{letter-spacing:.2px}
/* header tamu = header beranda tamu: Masuk + tombol putih Daftar (target sentuh 44 px) */
.top .nv.gst{display:flex;align-items:center;gap:12px}
.top .nv.gst a.lk{font-size:15px;font-weight:500;opacity:1;padding:10px 8px;min-height:44px;display:inline-flex;align-items:center}
.top .nv.gst a.cta{background:#fff;color:#163f94;font-size:15px;font-weight:600;border-radius:10px;padding:0 14px;min-height:40px;display:inline-flex;align-items:center;gap:.3em;opacity:1}
@media (max-width:480px){.top .nv.gst .xs{display:none}}
.btn{padding-left:16px;padding-right:16px}.btn:disabled{box-shadow:none}
.menu summary{font-size:15px}
@media (max-width:520px){.top{padding:8px 14px;padding-top:max(8px,env(safe-area-inset-top));min-height:60px}.top a.brand{font-size:17px}
  main{margin-top:16px;padding:0 14px}.card{padding:16px}main>h1,main>div>h1,main>section>h1{font-size:25px;line-height:1.15}main h2{font-size:19px}.card h2{font-size:18px}}
/* Selaras dengan kartu MK simulator: kartu sudut 20 + bayangan lembut + cahaya biru tipis; tombol pil; kontrol sudut 12. */
.card{border-radius:20px;background:radial-gradient(120% 80% at 0% 0%,rgba(126,166,255,.10),rgba(126,166,255,0) 50%),var(--card);box-shadow:0 1px 2px rgba(10,20,50,.05),0 8px 24px rgba(13,37,96,.07)}
.btn{border-radius:99px}
input[type=email],input[type=password],input[type=text],input[type=tel],select,textarea{border-radius:12px}
.notice,.ok,.err{border-radius:16px}
.top .nv.gst a.cta{border-radius:99px}
@media (prefers-color-scheme: dark){.card{background:radial-gradient(120% 80% at 0% 0%,rgba(126,166,255,.08),rgba(126,166,255,0) 50%),var(--card);box-shadow:0 0 0 1px rgba(255,255,255,.03),0 10px 26px rgba(0,0,0,.25)}}
@media (max-width:520px){.card{border-radius:18px}}
/* Audit antislop 001 (anti-slop/audit-001-2026-12-09.md). */
/* #13 Aksi utama kuning, sama dengan simulator (keputusan pemilik 9 Des 2026). Aksi sekunder: .btn.ghost. */
:root{--primary:#ffc928;--primaryInk:#1b1b1b;--primaryPress:#c99a00}
.btn{background:var(--primary);border-color:var(--primary);color:var(--primaryInk);box-shadow:0 4px 0 var(--primaryPress)}
.btn:not(:disabled):active{box-shadow:0 2px 0 var(--primaryPress)}
.btn:not(:disabled):hover{filter:brightness(1.04)}.btn.ghost:not(:disabled):hover{filter:none;background:var(--bg)}
.btn:disabled{background:var(--line);border-color:var(--line);color:var(--mute);cursor:not-allowed}
/* Cincin fokus: biru tua di latar terang (kuning hanya 1,5:1 di sana), kuning di header biru dan mode gelap. */
:focus-visible{outline:3px solid #163f94;outline-offset:2px}
.top :focus-visible{outline-color:var(--yellow)}
@media (prefers-color-scheme: dark){:focus-visible{outline-color:var(--yellow)}}
/* #5 Kursor tangan untuk semua kontrol yang bisa diklik; kontrol nonaktif tidak. */
select,summary,label[for],label:has(> input[type=checkbox]),label:has(> input[type=radio]),input[type=checkbox],input[type=radio]{cursor:pointer}
:disabled,label:has(> input:disabled){cursor:not-allowed}
/* #2 Target sentuh minimal 44 px. */
.top a.brand{min-height:44px}
.top .nv.gst a.cta{min-height:44px}
  .top .nv a{min-height:44px;display:inline-flex;align-items:center}
.top .bell{min-width:44px;min-height:44px;align-items:center;justify-content:center}
.top .menu .dd a,.top .menu .dd button{min-height:44px;display:flex;align-items:center}
.btn.sm{min-height:44px}
.notice-row .x{min-width:44px;min-height:44px;margin:-10px -10px 0 0;border-radius:12px;display:inline-grid;place-items:center}
.notice-row .x:hover{background:rgba(0,0,0,.06)}
/* #11 Pemberitahuan netral memakai biru (informasi), bukan hijau (berhasil). */
.info{background:#e8eefb;color:#14306f;border:1px solid #c7d5f3;border-radius:16px;padding:12px 16px;margin-bottom:14px}
@media (prefers-color-scheme: dark){.info{background:#18264a;color:#dbe5ff;border-color:#2d4479}}
/* #3 Blok kode yang bisa digulir dapat dijangkau keyboard (tabindex di Contributor::markdown). */
.doc pre:focus-visible{outline-offset:0}
.doc .doc-title{font-size:22px;margin:24px 0 8px}.legal .doc-title{font-size:18px;margin:12px 0 6px}
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.doc .task{list-style:none;margin-left:-18px}.doc .task .st{display:inline-block;min-width:1.4em;font-weight:700}
</style>
</head>
<body>
<header class="top"><a class="brand" href="/"><span class="mark" aria-hidden="true"><i class="f"></i><i></i><i></i><i class="y"></i></span>UO Simulator</a><span class="sp"></span>
@auth<nav class="nv">@foreach (\App\Support\AccountMenu::items(auth()->user()) as $mi)@if ($mi['nav'])<a href="{{ $mi['href'] }}">{{ $mi['short'] }}</a>@endif @endforeach</nav>@php $uoUnread = \App\Http\Controllers\NotificationController::unread(auth()->user()); @endphp<a class="bell" href="/pemberitahuan" aria-label="Pemberitahuan{{ $uoUnread ? ", $uoUnread belum dibaca" : '' }}"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/></svg>@if ($uoUnread)<span class="bc">{{ $uoUnread > 9 ? '9+' : $uoUnread }}</span>@endif</a><details class="menu"><summary aria-label="Menu akun"><span class="av" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim(auth()->user()->name) ?: 'A', 0, 1)) }}</span><span class="nm">{{ auth()->user()->name }}</span></summary>
<div class="dd">@foreach (\App\Support\AccountMenu::items(auth()->user()) as $mi)<a @if ($mi['nav']) class="only-hp" @endif href="{{ $mi['href'] }}">{{ $mi['label'] }}</a>@endforeach
<hr><form method="post" action="/keluar" style="margin:0">@csrf<button>Keluar</button></form></div></details>@endauth
@guest<nav class="nv gst"><a class="lk" href="/masuk">Masuk</a><a class="cta" href="/daftar">Daftar<span class="xs">gratis</span></a></nav>@endguest
</header>
<main>
@if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
@if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
@if (session('info'))<div class="info" role="status">{{ session('info') }}</div>@endif
@yield('content')
</main>
<script>(function(){var t=0;function f(){t=0;document.body.classList.toggle('scrolled',scrollY>4)}addEventListener('scroll',function(){if(!t)t=requestAnimationFrame(f)},{passive:true});f();
var m=document.querySelector('.top .menu');if(m)document.addEventListener('click',function(e){if(m.open&&!m.contains(e.target))m.open=false})})()</script>
</body>
</html>
