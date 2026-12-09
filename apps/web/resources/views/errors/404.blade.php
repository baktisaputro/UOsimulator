@extends('errors.layout')
@section('title', 'Halaman tidak ditemukan')
@section('code', '404')
@section('heading', 'Halaman ini tidak ditemukan')
@section('body')
  <p>Alamatnya mungkin salah ketik, atau halamannya sudah dipindah. Mata kuliah dan latihan Anda tetap ada di beranda.</p>
@endsection
@section('actions')<a class="p" href="/">Ke beranda</a><a class="s" href="/mata-kuliah">Pilih mata kuliah</a>@endsection
