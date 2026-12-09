@php
    /* Beranda tamu (PRD §4.14), dirender di server: judul, kolom cari, dan daftar MK sudah ada di HTML pertama,
       tanpa menunggu simulator 100 KB. Skrip kecil di bawah hanya menambah pencarian dan penelusuran. */
    $L = $cfg['links'];
    $row = fn (array $r) => ['code' => $r[0], 'name' => $r[1], 'ready' => (bool) $r[2], 'n' => $r[3], 'min' => $r[4]];
    $small = $cfg['all'] !== null;
    $list = array_map($row, $small ? $cfg['all'] : $cfg['recent']);
    $reg = fn ($code) => $L['register'].'?mk='.urlencode($code);
    $icons = [
        'search' => '<path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/>',
        'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'book' => '<path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/>',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'timer' => '<line x1="10" x2="14" y1="2" y2="2"/><line x1="12" x2="15" y1="14" y2="11"/><circle cx="12" cy="14" r="8"/>',
        'target' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'right' => '<path d="m9 18 6-6-6-6"/>',
        'file' => '<path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/><path d="M14 2v5a1 1 0 0 0 1 1h5"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
    ];
    $ic = fn ($n, $s = 20) => '<svg class="ic" viewBox="0 0 24 24" width="'.$s.'" height="'.$s.'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$n].'</svg>';
    $shots = is_file(public_path('img/beranda/simulasi.webp')) && is_file(public_path('img/beranda/hasil.webp'));
    // ?v=<waktu ubah berkas>: gambar baru langsung terlihat walau versi lama tersimpan di cache browser
    $img = fn ($n) => '/img/beranda/'.$n.'.webp?v='.(@filemtime(public_path('img/beranda/'.$n.'.webp')) ?: 0);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Latihan UAS untuk mata kuliah UT Anda | UO Simulator</title>
<meta name="description" content="Soal latihan UAS per mata kuliah Universitas Terbuka, disusun dari BMP, lengkap dengan pembahasan dan rujukan halaman. Gratis.">
<meta property="og:title" content="Latihan UAS untuk mata kuliah UT Anda">
<meta property="og:description" content="Soal latihan disusun dari BMP, lengkap dengan pembahasan dan rujukan halaman. Gratis.">
<meta property="og:type" content="website">
<meta property="og:site_name" content="UO Simulator">
@if ($shots)<meta property="og:image" content="{{ url($img('simulasi')) }}">@endif
<meta name="theme-color" content="#163f94">
<style id="uofont" media="print">@font-face{font-family:"IBM Plex Sans";font-style:normal;font-weight:400 700;font-display:swap;src:url(/fonts/plex-sans-v23.woff2) format("woff2")}
@font-face{font-family:"IBM Plex Mono";font-style:normal;font-weight:500;font-display:swap;src:url(/fonts/plex-mono-500-v23.woff2) format("woff2")}</style>
<script>addEventListener('load',function(){document.getElementById('uofont').media='all'})</script>
<style>
:root{color-scheme:light dark;--bg:#f3f5f9;--card:#fff;--ink:#141b2b;--mute:#5b6579;--line:#dde2ec;--blue:#163f94;--blueBg:#163f94;--tint:#e8eefb;
--hero:#163f94;--heroInk:#fff;--heroMute:#c9d6f2;--deep:#0f2b6b;--yellow:#ffc928;--grey:#e6e9f0;--shadow:0 1px 2px rgba(15,27,55,.06),0 8px 24px rgba(15,27,55,.08)}
@media (prefers-color-scheme: dark){:root{--bg:#0f1522;--card:#172033;--ink:#e7ecf5;--mute:#9aa6bd;--line:#2a3550;--blue:#7ea6ff;--blueBg:#2b4fa8;--tint:#1d2a48;
--hero:#14275a;--heroMute:#b3c3e6;--deep:#0b1530;--grey:#26304a;--shadow:0 1px 2px rgba(0,0,0,.3),0 8px 24px rgba(0,0,0,.25)}}
*{box-sizing:border-box}[hidden]{display:none!important}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 "IBM Plex Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-text-size-adjust:100%}
a{color:var(--blue)}:focus-visible{outline:3px solid var(--yellow);outline-offset:2px}
.wrap{max-width:1080px;margin:0 auto;padding:0 20px}
.ic{flex:none;display:block}
.vh{position:absolute!important;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
/* masthead + hero: satu pita biru */
.hero{background:var(--hero);color:var(--heroInk);position:relative;z-index:2}
.deco{position:absolute;inset:0;overflow:hidden;pointer-events:none}
.mast{display:flex;align-items:center;gap:12px;min-height:64px}
.brand{display:flex;align-items:center;gap:10px;color:#fff;text-decoration:none;font-weight:700;font-size:18px;letter-spacing:-.01em}
.mark{width:30px;height:30px;border-radius:8px;background:#fff;display:grid;grid-template-columns:repeat(2,8px);gap:3px;place-content:center}
.mark i{width:8px;height:8px;border-radius:50%;border:1.6px solid var(--blueBg)}.mark i.f{background:var(--blueBg)}.mark i.y{background:var(--yellow);border-color:var(--yellow)}
.mast .sp{flex:1}
.mast a.lk{color:#fff;text-decoration:none;font-weight:500;padding:10px 6px;min-height:44px;display:inline-flex;align-items:center}
.mast a.cta{background:#fff;color:#163f94;text-decoration:none;font-weight:600;border-radius:10px;padding:0 16px;min-height:44px;display:inline-flex;align-items:center;gap:.3em}
.hgrid{display:grid;gap:32px;padding:16px 0 40px}
.hero h1{font-size:clamp(31px,7.6vw,50px);line-height:1.08;letter-spacing:-.025em;margin:0 0 14px;max-width:17ch;font-weight:700;text-wrap:balance}
.hero .lead{color:var(--heroMute);font-size:clamp(16px,2.2vw,19px);margin:0 0 26px;max-width:46ch}
.lsearch{position:relative;max-width:560px}
.lsearch label{display:block;font-weight:500;margin:0 0 8px;color:#fff}
.qbox{position:relative}.qbox .ic{position:absolute;left:16px;top:50%;transform:translateY(-50%);color:#5b6579;pointer-events:none}
#q{width:100%;min-height:58px;border:0;border-radius:14px;padding:12px 16px 12px 50px;font:inherit;font-size:17px;background:#fff;color:#141b2b;box-shadow:0 0 0 1px rgba(255,255,255,.2),0 10px 30px rgba(5,15,45,.28);-webkit-appearance:none;appearance:none}
#q::placeholder{color:#6b7488}
#q:focus-visible{outline:3px solid var(--yellow);outline-offset:3px}
.res{list-style:none;margin:8px 0 0;padding:6px;position:absolute;left:0;right:0;z-index:5;background:var(--card);color:var(--ink);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);max-height:min(60vh,440px);overflow:auto}
.res [role=option]{display:grid;grid-template-columns:auto 1fr;gap:2px 12px;padding:10px 12px;border-radius:10px;cursor:pointer;min-height:44px}
.res [role=option][aria-selected=true],.res [role=option]:hover{background:var(--tint)}
.res .meta{grid-column:2;color:var(--mute);font-size:14px}.res .nm{font-weight:600}
.res .ask{padding:10px 12px;color:var(--mute);font-size:15px}
.code{font-family:"IBM Plex Mono",ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;font-weight:500;letter-spacing:.02em;background:var(--tint);color:var(--blue);border-radius:6px;padding:3px 7px;align-self:start;white-space:nowrap}
.lsub{margin:14px 0 0;color:var(--heroMute);font-size:15px}.lsub a{color:#fff;font-weight:600}
.trust{list-style:none;margin:30px 0 0;padding:0;display:flex;flex-wrap:wrap;gap:10px 22px;color:var(--heroMute);font-size:14.5px}
.trust li{display:flex;align-items:center;gap:8px}.trust .ic{color:var(--yellow)}
/* bulatan LJU: motif lembar jawaban, hanya hiasan */
.lju{display:none;position:absolute;opacity:.13}
.lju i{width:22px;height:22px;border-radius:50%;border:2px solid #fff}.lju i.f{background:#fff}
.shot-hero{display:none}
.phone{margin:0;border-radius:30px;background:#0b1224;padding:9px;box-shadow:0 24px 60px rgba(5,12,40,.35);width:100%;max-width:300px}
.phone img{display:block;width:100%;height:auto;border-radius:22px;background:#f3f5f9}
@media (min-width:900px){
  .hgrid{grid-template-columns:minmax(0,1fr) 300px;align-items:center;padding:36px 0 56px;gap:56px}
  .shot-hero{display:block;justify-self:end;transform:rotate(1.5deg)}
  .lju{display:grid;grid-template-columns:repeat(6,22px);gap:12px;left:46%;bottom:-40px}
}
/* Bilah atas melayang: menyatu dengan pita biru di atas, berlatar tembus + blur dan berbayang setelah digulir. */
.mastbar{position:sticky;top:0;z-index:30;background:var(--hero);color:#fff;padding-top:env(safe-area-inset-top);transition:background-color .2s ease,box-shadow .2s ease}
body.scrolled .mastbar{background:rgba(22,63,148,.9);-webkit-backdrop-filter:saturate(160%) blur(12px);backdrop-filter:saturate(160%) blur(12px);box-shadow:0 1px 0 rgba(255,255,255,.08),0 8px 24px rgba(8,20,60,.22)}
@media (prefers-color-scheme: dark){body.scrolled .mastbar{background:rgba(20,39,90,.9)}}
.mast{min-height:60px}
html{scroll-padding-top:76px}
@media (max-width:380px){.mast .xs{display:none}.mast a.cta{padding:0 14px}.mast a.lk{padding:10px 4px}}
/* isi */
main{padding:8px 0 24px}
section{padding:40px 0 8px}
h2{font-size:clamp(22px,4.4vw,28px);line-height:1.2;letter-spacing:-.015em;margin:0 0 6px}
.sec-lead{color:var(--mute);margin:0 0 20px;max-width:60ch}
.rows{list-style:none;margin:0;padding:0;display:grid;gap:10px}
@media (min-width:720px){.rows{grid-template-columns:1fr 1fr}}
.rows li a.mk{display:grid;grid-template-columns:auto 1fr auto;gap:4px 14px;align-items:center;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px;text-decoration:none;color:var(--ink);min-height:76px;height:100%;transition:border-color .15s,background-color .15s}
.rows li a.mk:hover{border-color:var(--blue)}
.mk .nm{font-weight:600;line-height:1.35;overflow-wrap:anywhere}
.mk .meta{grid-column:2;color:var(--mute);font-size:14px}.mk .meta .ic{display:inline-block;vertical-align:-3px;margin-right:5px}
.mk .go{grid-row:1 / span 2;grid-column:3;color:var(--mute)}
.mk .code{grid-row:1 / span 2}
 @media (max-width:559px){.rows li a.mk{grid-template-columns:1fr auto}.mk .code{grid-row:auto;justify-self:start}.mk .nm,.mk .meta{grid-column:1}.mk .go{grid-column:2;grid-row:1 / span 3}}
.mk.off .code{background:var(--grey);color:var(--mute)}
.mk .ask{color:var(--blue);font-weight:500}
.browse{display:grid;gap:12px;margin-bottom:16px}@media (min-width:640px){.browse{grid-template-columns:2fr 1fr}}
.browse label{display:block;font-weight:500;margin-bottom:6px}
select{width:100%;min-height:48px;border:1px solid var(--line);border-radius:12px;padding:8px 12px;background:var(--card);color:inherit;font:inherit}
.more{color:var(--mute);margin:14px 0 0}
.btn{min-height:44px;padding:10px 18px;border-radius:10px;border:1px solid var(--line);background:var(--card);color:var(--ink);font:inherit;font-weight:500;cursor:pointer}
/* contoh tampilan */
.shots{display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start}
.shots figure{margin:0;min-width:0}.shots .phone{padding:5px;border-radius:20px}.shots .phone img{border-radius:15px}
.shots figcaption{margin-top:10px;font-size:14px;color:var(--mute)}.shots figcaption b{display:block;color:var(--ink)}
@media (min-width:900px){.shots{grid-template-columns:repeat(2,300px);justify-content:start;gap:48px}.shots .phone{padding:9px;border-radius:30px}.shots .phone img{border-radius:22px}.shots figcaption{font-size:15px}}
/* mode */
.modes{display:grid;gap:12px;margin:0}@media (min-width:760px){.modes{grid-template-columns:repeat(3,1fr)}}
.modes div{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:20px}
.modes dt{display:flex;align-items:center;gap:12px;font-weight:700;font-size:18px;margin-bottom:6px}
.modes .badge{width:40px;height:40px;border-radius:12px;background:var(--tint);color:var(--blue);display:grid;place-items:center}
.modes dd{margin:0;color:var(--mute)}
/* catatan */
.note{display:flex;gap:16px;align-items:flex-start;background:var(--card);border:1px solid var(--line);border-left:4px solid var(--blue);border-radius:14px;padding:20px}
.note .ic{color:var(--blue);margin-top:2px}.note p{margin:0;max-width:70ch}
.final{margin-top:40px;background:var(--hero);color:#fff;border-radius:20px;padding:28px;display:flex;flex-wrap:wrap;gap:16px 24px;align-items:center;justify-content:space-between}
.final h2{margin:0;font-size:clamp(20px,3.6vw,24px)}.final p{margin:4px 0 0;color:var(--heroMute)}
.final a{background:#fff;color:#163f94;text-decoration:none;font-weight:600;border-radius:12px;padding:0 22px;min-height:48px;display:inline-flex;align-items:center}
.lfoot{background:var(--deep);color:#c3cde3;margin-top:48px;padding:28px 0 36px;font-size:15px}
.lfoot nav{display:flex;flex-wrap:wrap;gap:4px 22px;margin-bottom:10px}.lfoot a{color:#fff;min-height:44px;display:inline-flex;align-items:center}
@media (prefers-reduced-motion: reduce){*{transition:none!important;scroll-behavior:auto!important}.shot-hero{transform:none!important}}
/* Header & komponen disamakan dengan halaman situs (layout.blade.php): header selebar layar, tinggi 60, logo
   17/18 px, Masuk 15 px + tombol putih Daftar, warna header gelap #1f3a80; kartu sudut 16; tombol bertepi 3D. */
.mastbar>.wrap{max-width:none;padding:0 max(4vw,16px)}
.brand{letter-spacing:.2px;white-space:nowrap}
.mast a.lk{font-size:15px;font-weight:500;padding:10px 8px}
.mast a.cta{font-size:15px;min-height:40px;padding:0 14px}
@media (prefers-color-scheme: dark){.mastbar{background:#1f3a80}body.scrolled .mastbar{background:rgba(31,58,128,.92)}}
body.scrolled .mastbar{background:rgba(22,63,148,.94)}
.mk,.modes div,.note{border-radius:16px}
@media (min-width:521px){.mk{padding:18px}}
.final a{box-shadow:0 4px 0 rgba(8,20,60,.35)}.final a:active{transform:translateY(2px);box-shadow:0 2px 0 rgba(8,20,60,.35)}
@media (max-width:520px){.mastbar>.wrap{padding:0 14px}.brand{font-size:17px}}
@media (max-width:480px){.mast .xs{display:none}}
@media (min-width:521px){.mast{min-height:64px}}
@media (prefers-color-scheme: dark){body.scrolled .mastbar{background:rgba(31,58,128,.92)}}
/* Selaras dengan kartu MK: kartu sudut 20 + bayangan lembut + cahaya biru tipis; tombol pil. */
.mk,.modes div,.note{border-radius:20px;box-shadow:0 1px 2px rgba(10,20,50,.05),0 8px 24px rgba(13,37,96,.07)}
.mk,.modes div{background:radial-gradient(120% 80% at 0% 0%,rgba(126,166,255,.10),rgba(126,166,255,0) 50%),var(--card)}
.mast a.cta,.final a{border-radius:99px}
@media (prefers-color-scheme: dark){.mk,.modes div,.note{box-shadow:0 0 0 1px rgba(255,255,255,.03),0 10px 26px rgba(0,0,0,.25)}.mk,.modes div{background:radial-gradient(120% 80% at 0% 0%,rgba(126,166,255,.08),rgba(126,166,255,0) 50%),var(--card)}}
/* Audit antislop 001: target sentuh 44 px (#2) dan aksi utama kuning (#13). */
.mast a.cta{min-height:44px;background:#ffc928;color:#1b1b1b;box-shadow:0 3px 0 #c99a00}
.mast a.brand{min-height:44px;display:inline-flex;align-items:center}
.final a{background:#ffc928;color:#1b1b1b;box-shadow:0 4px 0 #c99a00}
label[for],select,summary{cursor:pointer}
</style>
</head>
<body>
<div class="mastbar"><div class="wrap">
    <nav class="mast" aria-label="Utama">
      <a class="brand" href="/"><span class="mark" aria-hidden="true"><i class="f"></i><i></i><i></i><i class="y"></i></span>UO Simulator</a>
      <span class="sp"></span>
      <a class="lk" id="navLogin" href="{{ $L['login'] }}">Masuk</a>
      <a class="cta" href="{{ $L['register'] }}">Daftar<span class="xs">gratis</span></a>
    </nav>
</div></div>
<header class="hero">
  <div class="deco" aria-hidden="true"><div class="lju">@foreach ([1,0,1,1,0,1,0,1,0,0,1,1,1,0,1,0,1,0] as $f)<i class="{{ $f ? 'f' : '' }}"></i>@endforeach</div></div>
  <div class="wrap">
    <div class="hgrid">
      <div>
        <h1>Latihan UAS untuk mata kuliah UT Anda</h1>
        <p class="lead">Soal latihan disusun dari BMP, lengkap dengan pembahasan dan rujukan halaman. Gratis.</p>
        <div class="lsearch">
          <label for="q">Cari mata kuliah atau kode, mis. EKMA4483</label>
          <div class="qbox">{!! $ic('search', 22) !!}<input id="q" type="search" autocomplete="off" spellcheck="false" enterkeyhint="search" role="combobox" aria-expanded="false" aria-controls="res" aria-autocomplete="list" placeholder="Ketik nama atau kode"></div>
          <ul id="res" class="res" role="listbox" aria-label="Hasil pencarian" hidden></ul>
          <p class="vh" id="live" aria-live="polite"></p>
        </div>
        <p class="lsub">Belum punya akun? <a href="{{ $L['register'] }}">Daftar gratis</a> · Sudah punya? <a href="{{ $L['login'] }}">Masuk</a></p>
        <ul class="trust">
          <li>{!! $ic('shield', 18) !!}Tidak meminta kata sandi UT</li>
          <li>{!! $ic('book', 18) !!}Pembahasan dengan rujukan BMP</li>
          <li>{!! $ic('lock', 18) !!}Riwayat latihan hanya milik Anda</li>
        </ul>
      </div>
      @if ($shots)
      <figure class="phone shot-hero"><img src="{{ $img('simulasi') }}" width="360" height="740" loading="lazy" decoding="async" alt="Layar simulasi UO Simulator di HP: soal pilihan ganda, pewaktu, dan nomor soal"></figure>
      @endif
    </div>
  </div>
</header>

<main class="wrap">
  @if ($small)
  <section aria-labelledby="lmk">
    <h2 id="lmk">Mata kuliah</h2>
    <p class="sec-lead">Pilih mata kuliah untuk mulai berlatih. Jumlah soal dan durasi mengikuti format simulasi tiap MK.</p>
    <ul class="rows" id="rows">
  @else
  <section aria-labelledby="ltl">
    <h2 id="ltl">Telusuri per program studi</h2>
    <p class="sec-lead">Pilih program studi dan semester untuk melihat mata kuliahnya.</p>
    <div class="browse">
      <div><label for="prodi">Program studi</label><select id="prodi"><option value="">Pilih program studi</option>
        @foreach (collect($cfg['programs'])->groupBy(fn ($p) => $p[2] ?: 'Lainnya') as $fac => $ps)<optgroup label="{{ $fac }}">@foreach ($ps as $p)<option value="{{ $p[0] }}">{{ $p[1] }}</option>@endforeach</optgroup>@endforeach
      </select></div>
      <div><label for="smt">Semester</label><select id="smt"><option value="">Semua</option></select></div>
    </div>
    <ul class="rows" id="brows"></ul><p class="more" id="bmore"></p>
  </section>
  @if (count($list))
  <section aria-labelledby="lbr">
    <h2 id="lbr">Baru ditambahkan</h2>
    <ul class="rows" id="rows">
  @endif
  @endif
  @if ($small || count($list))
    @foreach ($list as $r)
      <li><a class="mk{{ $r['ready'] ? '' : ' off' }}" href="{{ $reg($r['code']) }}"><span class="code">{{ $r['code'] }}</span><span class="nm">{{ $r['name'] }}</span>
        <span class="meta">@if ($r['ready']){!! $ic('timer', 16) !!}{{ $r['n'] }} soal · {{ $r['min'] }} menit @else Bank soal belum tersedia · <span class="ask">Minta ditambahkan</span>@endif</span>{!! str_replace('class="ic"', 'class="ic go"', $ic('right')) !!}</a></li>
    @endforeach
    </ul>
  </section>
  @endif

  @if ($shots)
  <section aria-labelledby="lct">
    <h2 id="lct">Seperti ini latihannya</h2>
    <p class="sec-lead">Tangkapan layar asli dari simulator, di layar HP.</p>
    <div class="shots">
      <figure><div class="phone"><img src="{{ $img('simulasi') }}" width="360" height="740" loading="lazy" decoding="async" alt="Layar simulasi: soal, pilihan jawaban, pewaktu, dan tombol Ragu-ragu"></div>
        <figcaption><b>Layar simulasi</b>Pewaktu, nomor soal seperti lembar jawaban, dan penanda Ragu-ragu.</figcaption></figure>
      <figure><div class="phone"><img src="{{ $img('hasil') }}" width="360" height="740" loading="lazy" decoding="async" alt="Halaman hasil: nilai, batas minimum, dan hasil per modul"></div>
        <figcaption><b>Halaman hasil</b>Nilai, perbandingan dengan batas minimum, dan modul yang perlu diulang.</figcaption></figure>
    </div>
  </section>
  @endif

  <section aria-labelledby="lmd">
    <h2 id="lmd">Tiga mode latihan</h2>
    <p class="sec-lead">Pilih sesuai kebutuhan Anda hari ini.</p>
    <dl class="modes">
      <div><dt><span class="badge">{!! $ic('timer', 22) !!}</span>Ujian</dt><dd>Waktu berjalan seperti UAS. Jawaban dinilai di akhir.</dd></div>
      <div><dt><span class="badge">{!! $ic('book', 22) !!}</span>Belajar</dt><dd>Pembahasan muncul setelah Anda menjawab.</dd></div>
      <div><dt><span class="badge">{!! $ic('target', 22) !!}</span>Evaluasi</dt><dd>Soal dipilih dari bagian yang masih lemah.</dd></div>
    </dl>
  </section>

  <section aria-labelledby="lnt">
    <h2 id="lnt" class="vh">Yang perlu Anda ketahui</h2>
    <div class="note">{!! $ic('shield', 24) !!}<p>UO Simulator adalah alat belajar independen buatan mahasiswa dan tidak berafiliasi dengan Universitas Terbuka. Kami tidak pernah meminta kata sandi UT Anda, soal disusun dari BMP, dan riwayat latihan hanya milik Anda. Selengkapnya di <a href="{{ $L['terms'] }}">Syarat dan Privasi</a>.</p></div>
    <div class="final"><div><h2>Mulai latihan pertama Anda</h2><p>Daftar dengan email, pilih mata kuliah, lalu kerjakan simulasi.</p></div><a href="{{ $L['register'] }}">Daftar gratis</a></div>
  </section>
</main>

<footer class="lfoot"><div class="wrap">
  <nav aria-label="Tautan kaki"><a href="{{ $L['terms'] }}">Syarat dan Privasi</a><a href="{{ $L['contribute'] }}">Jadi kontributor</a><a href="{{ $L['login'] }}">Masuk</a></nav>
  Tersedia untuk {{ $cfg['total'] }} mata kuliah.
</div></footer>

<script>(function(){var t=0;function f(){t=0;document.body.classList.toggle('scrolled',scrollY>8)}addEventListener('scroll',function(){if(!t)t=requestAnimationFrame(f)},{passive:true});f()})()</script>
<script>window.UO_PUBLIC={!! json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
<script>
(function(){
/* Pencarian MK (combobox ARIA 1.2) dan penelusuran per program studi. Sama perilakunya dengan beranda lama. */
var P=window.UO_PUBLIC,$=function(s){return document.querySelector(s)};
var esc=function(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})};
var nz=function(t){return String(t||'').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9 ]+/g,' ').replace(/\s+/g,' ').trim()};
function near(a,b){if(a===b)return true;var la=a.length,lb=b.length;if(Math.abs(la-lb)>1)return false;var i=0,j=0,d=0;
  while(i<la&&j<lb){if(a[i]===b[j]){i++;j++;continue}if(++d>1)return false;if(la>lb)i++;else if(lb>la)j++;else{i++;j++}}return d+(la-i)+(lb-j)<=1}
var LX={rows:null,loading:null};
function row(r){var n=nz(r[1]);return{code:r[0],name:r[1],ready:!!r[2],n:r[3],minutes:r[4],progs:r[5]||[],k:r[0].toLowerCase(),nn:n,w:n.split(' ')}}
if(P.all)LX.rows=P.all.map(row);
function load(){if(LX.rows)return Promise.resolve(LX.rows);if(LX.loading)return LX.loading;
  return LX.loading=fetch(P.idx,{credentials:'same-origin'}).then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json()}).then(function(d){LX.rows=d.c.map(row);return LX.rows})['catch'](function(e){LX.loading=null;throw e})}
function score(r,t){var tc=t.replace(/ /g,'');if(r.k===tc)return 100;if(r.k.indexOf(tc)===0)return 90;var sc=0,ws=t.split(' ');
  for(var i=0;i<ws.length;i++){var w=ws[i];if(r.k.indexOf(w)>=0){sc+=4;continue}if(r.w.some(function(x){return x.indexOf(w)===0})){sc+=3;continue}if(r.nn.indexOf(w)>=0){sc+=2;continue}
    if(w.length>=4&&r.w.some(function(x){return near(x,w)||near(x.slice(0,w.length),w)})){sc+=1;continue}return 0}return sc}
function find(q){var t=nz(q);if(!t)return[];return LX.rows.map(function(r){return[score(r,t),r]}).filter(function(x){return x[0]>0}).sort(function(a,b){return b[0]-a[0]||b[1].ready-a[1].ready||a[1].code.localeCompare(b[1].code)}).map(function(x){return x[1]})}
var href=function(r){return P.links.register+'?mk='+encodeURIComponent(r.code)};
var meta=function(r){return r.ready?r.n+' soal · '+r.minutes+' menit':'Bank soal belum tersedia · Minta ditambahkan'};
var IC_T='<svg class="ic" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="10" x2="14" y1="2" y2="2"/><line x1="12" x2="15" y1="14" y2="11"/><circle cx="12" cy="14" r="8"/></svg>';
var IC_R='<svg class="ic go" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';
function card(r){return'<li><a class="mk'+(r.ready?'':' off')+'" href="'+esc(href(r))+'"><span class="code">'+esc(r.code)+'</span><span class="nm">'+esc(r.name)+'</span><span class="meta">'+(r.ready?IC_T+esc(meta(r)):'Bank soal belum tersedia · <span class="ask">Minta ditambahkan</span>')+'</span>'+IC_R+'</a></li>'}

var q=$('#q'),res=$('#res'),live=$('#live'),cur=-1,items=[],showAll=false,missT=0,sent={};
function close(){res.hidden=true;q.setAttribute('aria-expanded','false');q.removeAttribute('aria-activedescendant');cur=-1}
function pick(li){var r=items.filter(function(x){return x.code===li.getAttribute('data-code')})[0];if(r)location.href=href(r)}
function draw(){var t=q.value.trim();if(!t){close();live.textContent='';return}
  if(!LX.rows){res.innerHTML='<li class="ask">Memuat daftar mata kuliah…</li>';res.hidden=false;return}
  items=find(t);cur=-1;var shown=items.slice(0,showAll?50:8);
  res.innerHTML=shown.map(function(r,i){return'<li role="option" id="o'+i+'" data-code="'+esc(r.code)+'" aria-selected="false"><span class="code">'+esc(r.code)+'</span><span class="nm">'+esc(r.name)+'</span><span class="meta">'+esc(meta(r))+'</span></li>'}).join('')
    +(items.length>shown.length?'<li class="ask"><button class="btn" id="qall" type="button">'+(showAll?'Persempit kata kunci untuk melihat lainnya':'Lihat semua ('+items.length+')')+'</button></li>':'')
    +'<li class="ask">'+(items.length?'Tidak menemukan MK Anda?':'Tidak ada mata kuliah yang cocok dengan “'+esc(t)+'”.')+' <a href="'+esc(P.links.register)+'">Daftar dan minta ditambahkan</a></li>';
  res.hidden=false;q.setAttribute('aria-expanded','true');live.textContent=items.length?items.length+' mata kuliah ditemukan':'Tidak ada hasil';
  var qa=$('#qall');if(qa)qa.onclick=function(){if(!showAll){showAll=true;draw()}};
  clearTimeout(missT);if(!items.length&&P.links.miss){var k=nz(t);if(k.length>=3&&!sent[k])missT=setTimeout(function(){sent[k]=1;
    fetch(P.links.miss,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':P.csrf,'X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({q:k})})['catch'](function(){})},1500)}}
function ensure(){if(LX.rows)return;load().then(draw,function(){if(q.value.trim()){res.innerHTML='<li class="ask">Daftar mata kuliah belum bisa dimuat. Periksa koneksi, lalu ketik lagi.</li>';res.hidden=false}})}
q.addEventListener('focus',ensure);
q.addEventListener('input',function(){showAll=false;ensure();draw()});
q.addEventListener('keydown',function(e){var o=[].slice.call(res.querySelectorAll('[role=option]'));
  if(e.key==='Escape'){close();return}if(!o.length)return;
  if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();cur=(cur+(e.key==='ArrowDown'?1:-1)+o.length)%o.length;o.forEach(function(x,i){x.setAttribute('aria-selected',String(i===cur))});q.setAttribute('aria-activedescendant',o[cur].id);o[cur].scrollIntoView({block:'nearest'})}
  if(e.key==='Enter'){e.preventDefault();pick(o[cur>=0?cur:0])}});
res.addEventListener('click',function(e){var li=e.target.closest('[role=option]');if(li)pick(li)});
document.addEventListener('click',function(e){if(!e.target.closest('.lsearch'))close()});

var pr=$('#prodi');if(pr){var sm=$('#smt'),rows=$('#brows'),more=$('#bmore'),lim=20;
  var list=function(){var pid=+pr.value;if(!pid){rows.innerHTML='';more.textContent='';return}
    if(!LX.rows){more.textContent='Memuat…';load().then(list,function(){more.textContent='Daftar belum bisa dimuat. Periksa koneksi, lalu coba lagi.'});return}
    var sem=function(r){var x=r.progs.filter(function(p){return p[0]===pid})[0];return x?x[1]:null};
    var inP=LX.rows.filter(function(r){return r.progs.some(function(x){return x[0]===pid})});
    var sems=inP.map(sem).filter(function(x,i,a){return x&&a.indexOf(x)===i}).sort(function(a,b){return a-b});
    if(sm.getAttribute('data-p')!==pr.value){sm.setAttribute('data-p',pr.value);sm.innerHTML='<option value="">Semua</option>'+sems.map(function(x){return'<option value="'+x+'">'+x+'</option>'}).join('')}
    var sv=+sm.value,r=inP.filter(function(x){return!sv||sem(x)===sv}).sort(function(a,b){return b.ready-a.ready||a.code.localeCompare(b.code)});
    rows.innerHTML=r.slice(0,lim).map(card).join('');
    more.innerHTML=r.length>lim?'Menampilkan '+lim+' dari '+r.length+'. <button class="btn" id="bm" type="button">Tampilkan lebih banyak</button>':r.length?r.length+' mata kuliah':'Belum ada mata kuliah untuk pilihan ini.';
    var bm=$('#bm');if(bm)bm.onclick=function(){lim+=20;list()}};
  pr.onchange=function(){lim=20;sm.value='';list()};sm.onchange=function(){lim=20;list()};pr.addEventListener('focus',function(){load()['catch'](function(){})},{once:true})}
})();
</script>
</body>
</html>
