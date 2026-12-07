@extends('layout')
@section('title', 'Verifikasi email')
@section('content')
<h1>Verifikasi email</h1>
@if (! $enabled)
  <p class="lead">Verifikasi email belum diaktifkan di UO Simulator. Anda tidak perlu melakukan apa pun.</p>
@elseif ($user->hasVerifiedEmail())
  <p class="lead">Email <b>{{ $user->email }}</b> sudah terverifikasi.</p>
@else
  <p class="lead">Kami mengirim tautan verifikasi ke <b>{{ $user->email }}</b>. Buka email itu lalu klik tautannya. Periksa juga folder spam.</p>
  <form method="post" action="/email/verifikasi">@csrf<button class="btn">Kirim ulang tautan</button></form>
@endif
<p class="note" style="margin-top:16px"><a href="/kontribusi">‹ Kontribusi</a></p>
@endsection
