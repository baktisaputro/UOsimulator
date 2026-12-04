@extends('layout')
@section('title', 'Daftar')
@section('content')
<h1>Daftar akun</h1>
<p class="lead">Akun ini terpisah dari akun UT. Kami tidak pernah meminta password SSO/myUT atau akses Perpustakaan Digital Anda.</p>
<form class="card" method="post" action="/daftar">@csrf
  <label>Nama<input type="text" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>
  <label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
  <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"><span class="note">Minimal 8 karakter. Buat password baru, bukan password UT.</span></label>
  <label>Ulangi password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
  <button class="btn">Daftar</button>
</form>
<p class="note">Sudah punya akun? <a href="/masuk">Masuk</a>.</p>
@endsection
