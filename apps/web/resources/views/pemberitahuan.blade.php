@extends('layout')
@section('title', 'Pemberitahuan')
@section('width', '640px')
@section('content')
<h1>Pemberitahuan</h1>
<p class="lead">Kabar tentang akun, permohonan, dan mata kuliah Anda. <a href="/pengaturan/notifikasi">Atur pemberitahuan</a></p>
@if (session('status'))<div class="ok" role="status">{{ session('status') }}</div>@endif
@if (collect($items)->where('read', false)->isNotEmpty())
  <form method="post" action="/pemberitahuan/baca-semua" style="margin-bottom:12px">@csrf<button class="btn ghost sm">Tandai semua dibaca</button></form>
@endif
<div class="card">
@forelse ($items as $i)
  <div class="row nt {{ $i['read'] ? 'rd' : '' }}">
    <div class="t">
      @unless ($i['read'])<span class="tag">Baru</span> @endunless
      @if ($i['kind'] === 'a')<span class="note">Pengumuman ·</span> @endif
      <b>{{ $i['title'] }}</b><br><span>{{ $i['body'] }}</span>
      <div class="note">{{ $i['at']?->locale('id')->diffForHumans() }}@if ($i['url']) · <a href="{{ $i['url'] }}">Buka</a>@endif</div>
    </div>
    <div class="btns">
      @unless ($i['read'])<form method="post" action="/pemberitahuan/{{ $i['id'] }}/baca">@csrf<button class="btn ghost sm" aria-label="Tandai dibaca: {{ $i['title'] }}">Dibaca</button></form>@endunless
      <form method="post" action="/pemberitahuan/{{ $i['id'] }}">@csrf @method('DELETE')<button class="btn ghost sm" aria-label="Hapus: {{ $i['title'] }}">Hapus</button></form>
    </div>
  </div>
@empty
  <p class="note" style="margin:0">Belum ada pemberitahuan.</p>
@endforelse
</div>
@endsection
