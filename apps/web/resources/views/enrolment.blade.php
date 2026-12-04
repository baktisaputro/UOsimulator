@extends('layout')
@section('title', 'Mata kuliah')
@section('width', '640px')
@section('content')
<h1>Mata kuliah Anda</h1>
<p class="lead">Pilih mata kuliah yang Anda ambil semester ini. Hanya mata kuliah ini yang muncul di simulator.</p>
<form class="card" method="post" action="/mata-kuliah">@csrf
  @forelse ($courses as $c)
    <label class="chk"><input type="checkbox" name="courses[]" value="{{ $c->id }}" @checked(in_array($c->id, $mine))>
      <span><b>{{ $c->code }}</b> · {{ $c->name }}<br><span class="note">{{ $c->questions_count ? $c->questions_count.' soal siap' : 'Bank soal sedang disusun' }}</span></span></label>
  @empty
    <p class="note">Belum ada mata kuliah.</p>
  @endforelse
  <button class="btn">Simpan</button>
</form>
@endsection
