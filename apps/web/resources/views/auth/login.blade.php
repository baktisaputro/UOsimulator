@extends('layout')
@section('title', 'Masuk')
@section('content')
<h1>Masuk</h1>
<p class="lead">Gunakan akun UO Simulator Anda. Ini <b>bukan</b> akun UT: jangan pakai password SSO/myUT di sini.</p>
<form class="card" method="post" action="/masuk">@csrf
  <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
  <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
  <label class="chk"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
  <button class="btn">Masuk</button>
</form>
<p class="note">Belum punya akun? <a href="/daftar">Daftar</a>. Lupa password? Hubungi admin.</p>
@endsection
