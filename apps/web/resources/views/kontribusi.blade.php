@extends('layout')
@section('title', 'Kontribusi')
@section('width', '640px')
@section('content')
<h1>Kontribusi soal</h1>
@if ($isContributor)
  <p class="lead">Anda kontributor. Soal yang Anda susun masuk sebagai draf, lalu ditinjau admin sebelum terbit di simulator.</p>
  <div class="card">
    <h2 class="h2">Mata kuliah Anda</h2>
    @if ($approvedCourses === null)
      <p class="note">Admin: semua mata kuliah.</p>
    @elseif ($approvedCourses->isEmpty())
      <p class="note">Belum ada mata kuliah yang disetujui. Hubungi admin.</p>
    @else
      <ul class="plain">@foreach ($approvedCourses as $c)<li><b>{{ $c->code }}</b> · {{ $c->name }}</li>@endforeach</ul>
    @endif
    <div class="btns" style="margin-top:14px">
      <a class="btn" href="/kontribusi/ekstensi">Ekstensi &amp; panduan</a>
      <a class="btn ghost" href="/admin/questions">Susun &amp; impor soal</a>
    </div>
  </div>
@else
  <p class="lead">Punya akses ke modul UT dan ingin membantu menyusun soal untuk mata kuliah Anda? Daftar jadi kontributor. Setelah disetujui admin, Anda mendapat ekstensi pembaca modul beserta panduannya.</p>
  @if ($application?->status === 'submitted')
    <div class="notice"><b>Permohonan sedang ditinjau.</b> Diajukan {{ $application->created_at->translatedFormat('j F Y') }} untuk {{ $application->courses()->pluck('code')->join(', ') }}.</div>
  @else
    @if ($application?->status === 'rejected')
      <div class="err"><b>Permohonan sebelumnya ditolak.</b> {{ $application->review_note }} Anda boleh mengajukan lagi.</div>
    @endif
    @if (! $open)
      <div class="notice">Pendaftaran kontributor <b>belum dibuka</b>: syarat kontribusi masih disiapkan. Silakan kembali lagi nanti.</div>
    @else
      <form class="card" method="post" action="/kontribusi">@csrf
        <h2 class="h2">Mata kuliah yang bisa Anda kontribusikan</h2>
        <input class="search" type="search" placeholder="Cari kode atau nama mata kuliah" data-filter aria-label="Cari mata kuliah">
        <div class="pick">
          @foreach ($courses as $c)
            <label class="chk" data-row="{{ strtolower($c->code.' '.$c->name) }}"><input type="checkbox" name="course_ids[]" value="{{ $c->id }}" @checked(in_array($c->id, old('course_ids', [])))> <span><b>{{ $c->code }}</b> · {{ $c->name }}</span></label>
          @endforeach
        </div>
        <h2 class="h2">Pernyataan</h2>
        @foreach ($statements as $k => $text)
          <label class="chk"><input type="checkbox" name="s_{{ $k }}" value="1" @checked(old("s_$k")) required> <span>{{ $text }}</span></label>
        @endforeach
        <details class="doc"><summary>Baca syarat kontribusi (versi {{ $termsVersion }})</summary>{{ $terms }}</details>
        <p class="note">Kami tidak meminta NIM, akun, atau password UT, dan tidak memeriksa akses Anda ke perpustakaan UT. Kualitas soal diperiksa admin lewat rujukan halaman modul.</p>
        <button class="btn">Ajukan permohonan</button>
      </form>
      <script>
      document.querySelector('[data-filter]')?.addEventListener('input',e=>{const q=e.target.value.toLowerCase().trim();document.querySelectorAll('.pick [data-row]').forEach(r=>r.hidden=q&&!r.dataset.row.includes(q))});
      </script>
    @endif
  @endif
@endif
@endsection
