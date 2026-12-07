@extends('layout')
@section('title', 'Daftar')
@section('content')
<h1>Daftar akun</h1>
<p class="lead">Akun ini terpisah dari akun UT. Kami tidak pernah meminta password SSO/myUT atau akses Perpustakaan Digital Anda.</p>
<form class="card" method="post" action="/daftar">@csrf
  @if ($mk)<input type="hidden" name="mk" value="{{ $mk->code }}">
    @if ($mkReady)<p class="note" style="margin-top:0">Setelah daftar, Anda langsung terdaftar di <b>{{ $mk->code }} · {{ $mk->name }}</b>. MK lain bisa ditambahkan di langkah berikutnya.</p>
    @else<p class="note" style="margin-top:0">Bank soal <b>{{ $mk->code }} · {{ $mk->name }}</b> belum tersedia. Setelah daftar dan memilih program studi, permintaan Anda untuk MK ini tercatat dan Anda diberi tahu saat soalnya siap.</p>@endif
  @endif
  <label>Nama<input type="text" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>
  <label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
  <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"><span class="note">Minimal 8 karakter. Buat password baru, bukan password UT.</span></label>
  <label>Ulangi password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
  <label>Kode undangan <span class="note" style="font-weight:400">(opsional)</span><input type="text" name="ref" value="{{ old('ref', $ref) }}" maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false"><span class="note">Dari teman atau komunitas Anda. Boleh dikosongkan.</span></label>
  <label class="chk"><input type="checkbox" name="accept_tos" value="1" required @checked(old('accept_tos'))> <span>Saya menyetujui <a href="/syarat" target="_blank">Syarat &amp; Ketentuan</a> UO Simulator.</span></label>
  <button class="btn">Daftar</button>
</form>
<p class="note">Sudah punya akun? <a href="/masuk">Masuk</a>.</p>
@endsection
