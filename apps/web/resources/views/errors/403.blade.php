@extends('errors.layout')
@section('title', 'Tidak punya akses')
@section('code', '403')
@section('heading', 'Anda tidak punya akses ke halaman ini')
@section('body')
  <p>Halaman ini hanya untuk peran tertentu, misalnya kontributor atau admin. Bila menurut Anda seharusnya bisa, masuk dengan akun yang tepat.</p>
@endsection
@section('actions')<a class="p" href="/">Ke beranda</a><a class="s" href="/kontribusi">Kontribusi</a>@endsection
