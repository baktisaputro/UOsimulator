@extends('layout')
@section('title', 'Sambungkan ekstensi')
@section('width', '600px')
@section('content')
<p class="note"><a href="/kontribusi">‹ Kontribusi</a></p>
<h1>Sambungkan ekstensi</h1>

@if (isset($token))
  {{-- Dibaca oleh ekstensi UT Modul Loader (skrip hanya aktif di halaman ini), lalu dihapus dari halaman. --}}
  <div id="uo-ext-token" data-token="{{ $token }}" data-name="{{ $name }}" hidden></div>
  <div class="card" id="sambung-status" aria-live="polite">
    <h2 class="h2" id="sambung-judul">Menyambungkan…</h2>
    <p class="note" id="sambung-teks">Menunggu ekstensi UT Modul Loader menerima sambungan. Biarkan halaman ini terbuka sebentar.</p>
  </div>
  <details class="card" id="sambung-manual">
    <summary><b>Ekstensi tidak tersambung otomatis?</b></summary>
    <p class="note">Pastikan ekstensi versi 0.4.0 atau lebih baru sudah terpasang, lalu kembali ke halaman Kontribusi dan sambungkan lagi. Bisa juga dengan menyalin kode ini ke kolom <b>Kode sambungan</b> di tab Kontribusi ekstensi:</p>
    <p><code class="hash" id="sambung-kode">{{ $token }}</code></p>
    <button type="button" class="btn sm ghost" id="sambung-salin">Salin kode</button>
    <p class="note">Kode ini seperti kata sandi: jangan dibagikan. Berlaku {{ \App\Models\ExtensionToken::DAYS }} hari dan bisa diputus kapan saja dari halaman Kontribusi.</p>
  </details>
  <script>(function(){
    var done=false;function ok(){if(done)return;done=true;
      document.getElementById('sambung-judul').textContent='Tersambung ✓';
      document.getElementById('sambung-teks').textContent='Ekstensi kini tersambung ke akun Anda. Tutup tab ini dan kembali ke ekstensi untuk mengirim soal.';
      document.getElementById('sambung-manual').hidden=true;}
    document.addEventListener('uo-ext-connected',ok);
    if(document.documentElement.dataset.uoExt==='ok')ok();
    setTimeout(function(){if(!done){document.getElementById('sambung-judul').textContent='Ekstensi belum merespons';
      document.getElementById('sambung-teks').textContent='Gunakan cara manual di bawah ini.';document.getElementById('sambung-manual').open=true;}},6000);
    document.getElementById('sambung-salin').addEventListener('click',function(){navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('sambung-kode').textContent.trim()).then(function(){document.getElementById('sambung-salin').textContent='Tersalin'})});
  })();</script>
@else
  <p class="lead">Dengan menyambungkan ekstensi UT Modul Loader ke akun Anda, Anda bisa mengirim soal langsung dari ekstensi: soal masuk sebagai draf di Bank Soal Anda, tanpa membuka panel.</p>
  <div class="card">
    <h2 class="h2">Yang dikirim ekstensi</h2>
    <ul class="plain conn">
      <li>✓ Hanya soal yang <b>Anda pilih untuk dikirim</b>: pertanyaan, pilihan, kunci, pembahasan, dan rujukan halaman.</li>
      <li>✗ <b>Tidak pernah</b> teks modul, hasil ekspor, atau aktivitas baca Anda.</li>
      <li>✗ Tidak ada data login Perpustakaan Digital UT.</li>
    </ul>
    <p class="note">Sambungan berlaku {{ \App\Models\ExtensionToken::DAYS }} hari dan bisa diputus kapan saja dari halaman Kontribusi.</p>
    @if (! $accepted)
      <div class="err">Setujui Perjanjian Kontributor versi terbaru dulu di <a href="/kontribusi">halaman Kontribusi</a>.</div>
    @else
      <form method="post" action="/kontribusi/sambungkan">@csrf
        <button class="btn" type="submit">Sambungkan ekstensi ke akun saya</button>
      </form>
    @endif
  </div>
@endif
@endsection
