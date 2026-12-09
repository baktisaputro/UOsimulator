@extends('layout')
@section('title', 'Mata kuliah')
@section('width', '680px')
@section('content')
<h1>Mata kuliah Anda</h1>
<p class="lead">Centang mata kuliah yang sedang Anda ambil. Hanya mata kuliah ini yang muncul di simulator.</p>
<p class="note" style="margin-top:-10px">
  @if ($user->program)
    {{ $user->program->name }}@if ($user->semester) · semester {{ $user->semester }}@endif ·
  @else
    Program studi belum diisi ·
  @endif
  <a href="/profil">{{ $user->program ? 'Ubah profil' : 'Isi profil agar rekomendasi lebih tepat' }}</a>
</p>

@if ($user->program && ! $programReady)
  <div class="notice"><b>Bank soal untuk {{ $user->program->name }} belum tersedia.</b><br>
    <span style="font-size:14px">Permintaan Anda membantu admin memutuskan bank soal mana yang disusun berikutnya. Sementara itu, Anda tetap bisa memakai mata kuliah lain di bawah.</span>
    <form method="post" action="/permintaan" style="margin-top:10px">@csrf
      @if (in_array(0, $requested, true))<button class="btn sm ghost" disabled>✓ Anda akan diberi tahu</button>
      @else<button class="btn sm ghost">Beri tahu saya saat siap</button>@endif
    </form>
    <p style="margin:10px 0 0;font-size:14px">Punya akses ke modul program studi ini? <a href="/kontribusi?prodi={{ $user->program_id }}#apply">Bantu susun soalnya</a>.</p>
  </div>
@endif

<form class="card" method="post" action="/mata-kuliah" id="mk">@csrf
  <input class="search" type="search" id="q" value="{{ request('q') }}" placeholder="Cari kode atau nama mata kuliah" aria-label="Cari mata kuliah">
  @forelse ($groups as $group => $items)
    <div class="grp" data-grp>{{ \App\Support\Recommender::LABELS[$group] }}</div>
    @foreach ($items as $it)
      @php($c = $it['course'])
      <div class="row" data-row data-text="{{ strtolower($c->code.' '.$c->name) }}">
        <label class="chk t"><input type="checkbox" name="courses[]" value="{{ $c->id }}" @checked(in_array($c->id, $mine)) @disabled(! $it['ready'] && ! in_array($c->id, $mine))>
          <span><b>{{ $c->code }}</b> · {{ $c->name }}<br>
          <span class="note">@if ($it['ready']){{ $c->ready_count }} soal siap @else Bank soal sedang disusun @endif @if ($it['semester'])· saran semester {{ $it['semester'] }}@endif</span></span></label>
        @if (! $it['ready'] && $user->program_id)
          @if (in_array($c->id, $requested, true))<span class="note">✓ Diminta</span>
          @else<button class="btn sm ghost" formaction="/permintaan" name="course_id" value="{{ $c->id }}">Beri tahu saya</button>@endif
          <a class="note" href="/kontribusi?prodi={{ $user->program_id }}&amp;mk={{ $c->id }}#apply">Bantu susun soalnya</a>
        @endif
      </div>
    @endforeach
  @empty
    <p class="note">Belum ada mata kuliah.</p>
  @endforelse
  <p class="note" id="none" hidden>Tidak ada mata kuliah yang cocok dengan pencarian.</p>
  <button class="btn" style="margin-top:16px">Simpan</button>
</form>
<script>
(function(){var q=document.getElementById('q');q.addEventListener('input',function(){var t=q.value.trim().toLowerCase(),any=false;
  document.querySelectorAll('[data-row]').forEach(function(r){var on=!t||r.dataset.text.indexOf(t)>-1;r.hidden=!on;if(on)any=true});
  document.querySelectorAll('[data-grp]').forEach(function(g){var n=g.nextElementSibling,vis=false;while(n&&n.hasAttribute('data-row')){if(!n.hidden)vis=true;n=n.nextElementSibling}g.hidden=!vis});
  document.getElementById('none').hidden=any});if(q.value)q.dispatchEvent(new Event('input'))})();
</script>
@endsection
