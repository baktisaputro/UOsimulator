@extends('layout')
@section('title', 'Profil')
@section('width', '520px')
@section('content')
<h1>{{ $onboarding ? 'Kenalan dulu, yuk' : 'Profil belajar' }}</h1>
<p class="lead">Dipakai hanya untuk menampilkan mata kuliah yang relevan lebih dulu. Semua mata kuliah tetap bisa Anda pilih. Kami tidak meminta NIM atau data akun UT.</p>
<form class="card" method="post" action="/profil">@csrf
  <label>Program studi
    <select name="program_id">
      <option value="">Belum memilih</option>
      @foreach ($programs as $faculty => $list)
        <optgroup label="{{ $faculty }}">
          @foreach ($list as $p)<option value="{{ $p->id }}" @selected(old('program_id', $user->program_id) == $p->id)>{{ $p->name }}</option>@endforeach
        </optgroup>
      @endforeach
    </select>
    <span class="note">Program studi Anda belum ada? Pilih yang terdekat atau lewati dulu.</span>
  </label>
  <label><span>Semester <span class="note" style="font-weight:400">(opsional)</span></span>
    <select name="semester">
      <option value="">Tidak diisi</option>
      @for ($i = 1; $i <= 14; $i++)<option value="{{ $i }}" @selected(old('semester', $user->semester) == $i)>Semester {{ $i }}</option>@endfor
    </select>
    <span class="note">Hanya petunjuk. Banyak mahasiswa UT mengambil MK lintas semester; yang paling menentukan adalah MK yang sedang Anda ambil (langkah berikutnya).</span>
  </label>
  <div class="btns">
    @if ($onboarding)<button class="btn ghost" name="skip" value="1" formnovalidate>Lewati dulu</button>@endif
    <button class="btn">{{ $onboarding ? 'Lanjut' : 'Simpan' }}</button>
  </div>
</form>
@endsection
