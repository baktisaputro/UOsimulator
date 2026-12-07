@extends('layout')
@section('title', 'Ganti kata sandi')
@section('content')
<h1>Ganti kata sandi</h1>
<p class="lead">Setelah diganti, semua perangkat lain yang masuk ke akun ini akan dikeluarkan. Jangan pakai kata sandi UT.</p>
@if (session('status'))<div class="ok" role="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="err" role="alert">{{ $errors->first() }}</div>@endif
<form class="card" method="post" action="/pengaturan/kata-sandi">@csrf
  <label>Kata sandi saat ini<input type="password" name="current_password" required autocomplete="current-password"></label>
  <label>Kata sandi baru<input type="password" name="password" required minlength="8" autocomplete="new-password"><span class="note">Minimal 8 karakter. Kata sandi yang pernah bocor di situs lain akan ditolak.</span></label>
  <label>Ulangi kata sandi baru<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
  <button class="btn">Ganti kata sandi</button>
</form>
@endsection
