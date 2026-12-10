@extends('layout')
@section('title', 'Masuk')
@section('content')
<h1>Masuk</h1>
<p class="lead">Gunakan akun UO Simulator Anda. Ini <b>bukan</b> akun UT: jangan pakai password SSO/myUT di sini.</p>
@if (session('mfa_login'))
  <div class="card"><p style="margin-top:0">Untuk akun dengan 2FA, masuk dilakukan di halaman verifikasi: isi email dan password lagi, lalu kode dari aplikasi autentikator.</p>
    <a class="btn" href="/admin/login">Lanjut ke halaman verifikasi 2FA</a></div>
@endif
<form class="card" method="post" action="/masuk">@csrf
  <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
  <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
  <label class="chk"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
  <input type="hidden" name="fragmen" id="fragmen" value="{{ old('fragmen') }}">
  <button class="btn">Masuk</button>
</form>
{{-- Tautan seperti /kontribusi/ekstensi#unduh dialihkan ke /masuk#unduh; bagian itu dibawa agar setelah masuk halaman terbuka di tempat yang sama. --}}
<script>(function(){var h=location.hash.slice(1);if(/^[a-z0-9][a-z0-9-]{0,63}$/.test(h))document.getElementById('fragmen').value=h})()</script>
<p class="note">Belum punya akun? <a href="/daftar">Daftar</a>. Lupa password? Hubungi admin.</p>
@endsection
