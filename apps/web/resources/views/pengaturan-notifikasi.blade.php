@extends('layout')
@section('title', 'Pengaturan pemberitahuan')
@section('width', '640px')
@section('content')
<h1>Pengaturan pemberitahuan</h1>
<p class="lead">Pilih kabar yang ingin Anda terima. Pemberitahuan tidak pernah muncul saat ujian berjalan.</p>
@if (session('status'))<div class="ok" role="status">{{ session('status') }}</div>@endif
<form class="card" method="post" action="/pengaturan/notifikasi">@csrf
  @foreach ($cats as $key => $c)
    <div class="row">
      <div class="t"><b>{{ $c['label'] }}</b>@if ($c['mandatory'])<br><span class="note">Selalu dikirim karena menyangkut akun atau hak Anda.</span>@endif</div>
      @if ($c['mandatory'])
        <span class="note">Wajib</span>
      @else
        @php $p = $prefs->get($key); @endphp
        <label class="chk"><input type="checkbox" name="in_app[{{ $key }}]" value="1" @checked($p?->in_app ?? true)> Di aplikasi</label>
        <label class="chk"><input type="checkbox" name="email[{{ $key }}]" value="1" @checked($p?->email ?? false)> Email</label>
      @endif
    </div>
  @endforeach
  @unless ($mail)<p class="note">Email belum aktif. Pilihan email akan dipakai begitu pengiriman email dinyalakan.</p>@endunless
  <button class="btn" style="margin-top:12px">Simpan</button>
</form>
<p class="note"><a href="/pemberitahuan">Kembali ke pemberitahuan</a></p>
@endsection
