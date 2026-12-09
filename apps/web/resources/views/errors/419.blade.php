@extends('errors.layout')
@section('title', 'Halaman kedaluwarsa')
@section('code', '419')
@section('heading', 'Halaman sudah terlalu lama terbuka')
@section('body')
  <p>Demi keamanan, formulir punya batas waktu. Isian Anda belum terkirim.</p>
  <p>Kembali ke halaman sebelumnya, muat ulang, lalu kirim lagi. Jawaban simulasi tidak terpengaruh karena tersimpan di perangkat Anda.</p>
@endsection
@section('actions')<a class="p" href="javascript:history.back()">Kembali dan muat ulang</a><a class="s" href="/">Ke beranda</a>@endsection
