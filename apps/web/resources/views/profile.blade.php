@extends('layout')
@section('title', 'Profil')
@section('width', '520px')
@section('content')
<h1>{{ $onboarding ? 'Lengkapi profil belajar' : 'Profil belajar' }}</h1>
<p class="lead">Dipakai hanya untuk menampilkan mata kuliah yang relevan lebih dulu. Semua mata kuliah tetap bisa Anda pilih. Kami tidak meminta NIM atau data akun UT.</p>
@if (session('status'))<div class="ok" role="status">{{ session('status') }}</div>@endif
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
@unless ($onboarding)
<div class="card">
  <h2 class="h2">Undangan</h2>
  @if ($referral)
    <p style="margin:0">Anda bergabung lewat undangan{{ $referralLabel ? " ($referralLabel)" : '' }}. Pengundang hanya melihat jumlah teman yang mendaftar, bukan identitas atau riwayat latihan Anda.</p>
  @elseif ($canClaim)
    <form method="post" action="/profil/kode-undangan">@csrf
      <label>Punya kode undangan?<input type="text" name="ref" value="{{ old('ref') }}" maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false">
        @error('ref')<span class="err" style="margin:6px 0 0">{{ $message }}</span>@enderror
        <span class="note">Hanya bisa dimasukkan sekali, dalam {{ config('afiliasi.profile_window_days') }} hari sejak mendaftar.</span></label>
      <button class="btn ghost">Pakai kode</button>
    </form>
  @endif
  <p class="note" style="margin-bottom:0"><a href="/undang">Undang teman belajar</a> · <a href="/pengaturan/kata-sandi">Ganti kata sandi</a> · <a href="/pengaturan/notifikasi">Pengaturan pemberitahuan</a></p>
</div>
@endunless
@endsection
