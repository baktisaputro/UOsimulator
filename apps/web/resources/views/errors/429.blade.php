@extends('errors.layout')
@section('title', 'Terlalu banyak percobaan')
@section('code', '429')
@section('heading', 'Terlalu banyak percobaan dalam waktu singkat')
@section('body')
  <p>Untuk melindungi akun, permintaan ini kami tahan sebentar. Tunggu sekitar satu menit, lalu coba lagi.</p>
@endsection
@section('actions')<a class="p" href="">Coba lagi</a><a class="s" href="/">Ke beranda</a>@endsection
