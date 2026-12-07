@extends('layout')
@section('title', 'Ekstensi & panduan')
@section('width', '720px')
@section('content')
<p class="note"><a href="/kontribusi">‹ Kontribusi</a></p>
<h1>Ekstensi &amp; panduan</h1>
<p class="lead">UT Modul Loader membaca modul yang Anda buka di reader Perpustakaan Digital UT, lewat sesi login Anda sendiri, dan menyimpannya hanya di komputer Anda. Ekstensi tidak mengirim apa pun ke server ini.</p>

<div class="card">
  @if (! $latest)
    <p>Belum ada rilis ekstensi. Admin akan mengunggahnya segera.</p>
  @elseif (! $accepted)
    <h2 class="h2">Setujui syarat kontribusi dulu</h2>
    <p class="note">Syarat versi {{ $termsVersion }}. Anda perlu menyetujuinya sekali, dan lagi setiap kali syarat diperbarui.</p>
    <details class="doc" open><summary>Syarat kontribusi</summary>{{ $terms }}</details>
    <form method="post" action="/kontribusi/syarat">@csrf
      <label class="chk"><input type="checkbox" name="agree" value="1" required> <span>Saya sudah membaca dan menyetujui syarat kontribusi versi {{ $termsVersion }}.</span></label>
      <button class="btn">Setujui</button>
    </form>
  @else
    <h2 class="h2">Versi {{ $latest->version }} <span class="tag">terbaru</span></h2>
    <p class="note">Rilis {{ $latest->released_at?->translatedFormat('j F Y') }} · {{ number_format($latest->size / 1024, 0, ',', '.') }} KB</p>
    @if ($latest->changelog)<div class="doc">{!! \Illuminate\Support\Str::markdown($latest->changelog, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}</div>@endif
    <a class="btn" href="/kontribusi/ekstensi/unduh/{{ $latest->version }}" download>Unduh ekstensi (.zip)</a>
    <p class="note" style="margin-top:12px">SHA-256: <code class="hash">{{ $latest->sha256 }}</code></p>
  @endif
  @php($others = $releases->where('id', '!=', $latest?->id))
  @if ($others->isNotEmpty())
    <details style="margin-top:12px"><summary class="note">Versi lain</summary>
      <ul class="plain">@foreach ($others as $r)
        <li>{{ $r->version }} · {{ $r->released_at?->translatedFormat('j M Y') }}
          @if ($r->isRevoked())<span class="tag bad">ditarik, jangan dipakai</span>@endif</li>
      @endforeach</ul>
    </details>
  @endif
</div>

<div class="doc guide">{{ $guide }}</div>
@endsection
