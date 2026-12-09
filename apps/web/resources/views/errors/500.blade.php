@extends('errors.layout')
@section('title', 'Terjadi kesalahan')
@section('code', '500')
@section('heading', 'Terjadi kesalahan di server')
@section('body')
  <p>Permintaan Anda gagal diproses. Kesalahan ini tercatat di log server.</p>
  <p>Jawaban simulasi tetap tersimpan di perangkat Anda dan dikirim ulang otomatis.</p>
@endsection
@section('actions')<a class="p" href="">Coba lagi</a><a class="s" href="/">Ke beranda</a>@endsection
