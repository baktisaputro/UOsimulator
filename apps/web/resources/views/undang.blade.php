@extends('layout')
@section('title', 'Undang teman')
@section('width', '560px')
@section('content')
<h1>Undang teman belajar</h1>
<p class="lead">Ajak teman satu prodi atau satu MK berlatih di UO Simulator. Bagikan tautan atau kode di bawah.</p>
<div class="card">
  @if ($active)
    <div class="lbl">Kode Anda</div>
    <p style="margin:0 0 14px"><b class="code-big">{{ $code->code }}</b></p>
    <label>Tautan undangan<input type="text" id="reflink" value="{{ $link }}" readonly></label>
    <div class="btns">
      <button class="btn" type="button" id="copy" data-copy="{{ $link }}">Salin tautan</button>
      <a class="btn ghost" href="https://wa.me/?text={{ rawurlencode('Latihan UAS UT pakai UO Simulator, yuk. Daftar lewat tautan ini: '.$link) }}" target="_blank" rel="noopener noreferrer">Bagikan ke WhatsApp</a>
    </div>
    <p class="note" id="copied" role="status" aria-live="polite"></p>
  @else
    <p class="err" style="margin:0">Kode undangan Anda sedang dinonaktifkan admin. Hubungi admin bila menurut Anda ini keliru.</p>
  @endif
  <div class="bal" style="margin-top:14px"><div><b>{{ $count }}</b><span>teman mendaftar lewat undangan Anda</span></div></div>
</div>
<div class="card">
  <h2 class="h2">Apa yang terjadi saat teman mendaftar?</h2>
  <ul class="plain">
    <li>Akun teman Anda tercatat bergabung lewat undangan Anda. Satu akun hanya punya satu pengundang.</li>
    <li>Anda hanya melihat jumlahnya, bukan nama atau riwayat latihan teman Anda.</li>
    <li>Saat ini undangan tidak memberi hadiah atau keuntungan. Bila kelak ada manfaat, kami umumkan lebih dulu.</li>
  </ul>
  <p class="note" style="margin-bottom:0">Jangan menjanjikan bocoran soal atau hasil ujian, dan jangan menyebut UO Simulator sebagai layanan resmi UT.</p>
</div>
<script>
document.getElementById('copy')?.addEventListener('click', async e => {
  const t = e.currentTarget.dataset.copy, out = document.getElementById('copied');
  try { await navigator.clipboard.writeText(t); out.textContent = 'Tautan disalin.'; }
  catch (_) { const i = document.getElementById('reflink'); i.select(); out.textContent = 'Tekan salin di keyboard Anda (Ctrl+C).'; }
});
</script>
@endsection
