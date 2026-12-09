@extends('layout')
@section('title', 'Kontribusi')
@section('width', '680px')
@section('content')
<h1>Kontribusi soal</h1>

@foreach ($notices as $n)
  <div class="ok notice-row"><div><b>{{ $n['title'] }}</b><br><span>{{ $n['body'] }}</span></div>
    <form method="post" action="/pemberitahuan/{{ $n['id'] }}/baca">@csrf<button class="x" aria-label="Tutup pemberitahuan">×</button></form></div>
@endforeach

@if ($isContributor)
  <p class="lead">Anda kontributor. Soal yang Anda susun masuk sebagai draf, lalu ditinjau admin sebelum terbit di simulator.</p>
  @if (! $agreementAccepted)
    <div class="card">
      <h2 class="h2">Perjanjian Kontributor diperbarui</h2>
      <p class="note">Setujui versi {{ $agreementVersion }} sebelum mengajukan soal baru atau mengunduh ekstensi.</p>
      <div class="legal" tabindex="0">{{ $agreement }}</div>
      <form method="post" action="/kontribusi/perjanjian">@csrf<input type="hidden" name="back" value="kontribusi">
        <label class="chk"><input type="checkbox" name="agree" value="1" required> <span>Saya sudah membaca dan menyetujui Perjanjian Kontributor versi {{ $agreementVersion }}.</span></label>
        <button class="btn">Setujui</button></form>
    </div>
  @endif
  <div class="card pts">
    <h2 class="h2">Poin kontribusi</h2>
    <div class="bal">
      <div><b>{{ number_format($balance['available'], 0, ',', '.') }}</b><span>tersedia</span></div>
      <div><b>{{ number_format($balance['pending'], 0, ',', '.') }}</b><span>tertunda</span></div>
    </div>
    <p class="note">Poin didapat dari soal Anda yang <b>diterbitkan</b> admin, dan tertunda {{ $pointRules['tunda'] }} hari sebelum tersedia. Soal yang ditarik membatalkan poinnya. Poin tidak bisa ditukar uang; penukaran ke manfaat di dalam UO Simulator akan diumumkan kemudian.</p>
    @if ($entries->isNotEmpty())
      <details class="hist"><summary>Riwayat poin</summary>
        <ul class="plain ledger">@foreach ($entries as $e)
          <li><span class="d {{ $e->delta < 0 ? 'neg' : '' }}">{{ $e->delta > 0 ? '+' : '' }}{{ $e->delta }}</span>
            <span class="w">{{ \App\Models\PointEntry::REASONS[$e->reason] ?? $e->reason }}@if ($e->question) · <b>{{ $e->question->ext_id }}</b> ({{ $e->question->course?->code }})@endif
              @if ($e->note)<br><span class="note">{{ $e->note }}</span>@endif</span>
            <span class="note">{{ $e->created_at->translatedFormat('j M Y') }}@if ($e->isPending())<br>tersedia {{ $e->available_at->translatedFormat('j M') }}@endif</span></li>
        @endforeach</ul>
      </details>
    @endif
  </div>
  <div class="card">
    <h2 class="h2">Mata kuliah Anda</h2>
    @if ($approvedCourses === null)
      <p class="note">Admin: semua mata kuliah.</p>
    @elseif ($approvedCourses->isEmpty())
      <p class="note">Belum ada MK yang boleh Anda susun. Pilih <b>Saya bisa bantu</b> pada daftar "Dibutuhkan kontributor" di bawah untuk mengajukan Permintaan Tambah MK.</p>
    @else
      <ul class="plain">@foreach ($approvedCourses as $c)<li><b>{{ $c->code }}</b> · {{ $c->name }}</li>@endforeach</ul>
    @endif
    <div class="btns" style="margin-top:14px">
      <a class="btn" href="/kontribusi/ekstensi">Ekstensi &amp; panduan</a>
      <a class="btn ghost" href="/admin/questions">Susun &amp; impor soal</a>
    </div>
  </div>
  <div class="card" id="sambungan">
    <h2 class="h2">Kirim soal dari ekstensi</h2>
    @if ($connections->isEmpty())
      <p class="note">Sambungkan ekstensi UT Modul Loader ke akun Anda agar soal bisa dikirim langsung dari ekstensi, tanpa membuka panel. Ekstensi hanya mengirim soal yang Anda pilih, tidak pernah teks modul.</p>
      <a class="btn ghost" href="/kontribusi/sambungkan">Sambungkan ekstensi</a>
    @else
      <ul class="plain conn">
        @foreach ($connections as $t)
          <li><span><b>Tersambung</b> {{ $t->created_at->translatedFormat('j M Y') }} · {{ $t->last_used_at ? 'terakhir dipakai '.$t->last_used_at->diffForHumans() : 'belum dipakai' }}<br><span class="note">Berlaku sampai {{ $t->expires_at->translatedFormat('j M Y') }}</span></span>
            <form method="post" action="/kontribusi/sambungan/{{ $t->id }}/putuskan">@csrf<button class="btn sm ghost">Putuskan</button></form></li>
        @endforeach
      </ul>
    @endif
  </div>
@else
  <p class="lead">Punya akses ke modul UT dan ingin membantu menyusun soal latihan untuk mata kuliah Anda? Daftar jadi kontributor. Setelah disetujui admin, Anda mendapat ekstensi pembaca modul beserta panduannya.</p>

  @php($st = $application?->status)
  @if ($st === 'pending')
    <div class="notice"><b>Permohonan menunggu keputusan admin.</b> Diajukan {{ $application->created_at->translatedFormat('j F Y') }}. Anda akan diberi tahu di halaman ini.</div>
  @elseif ($st === 'waitlisted')
    <div class="notice"><b>Permohonan Anda masuk daftar tunggu.</b> Permohonan Anda layak, tetapi belum dibutuhkan saat ini. Kami menyimpannya untuk dipertimbangkan nanti.@if ($application->review_note)<br><span class="note">Catatan admin: {{ $application->review_note }}</span>@endif</div>
  @elseif ($st === 'rejected')
    <div class="err"><b>Permohonan sebelumnya ditolak.</b> {{ $application->review_note }} Anda boleh mengajukan lagi; isian di bawah sudah terisi dari permohonan sebelumnya.</div>
  @elseif ($st === 'revoked')
    <div class="err"><b>Status kontributor Anda sudah dicabut.</b> Hubungi admin bila ada pertanyaan.</div>
  @endif

  @if ($st !== 'pending' && $st !== 'waitlisted' && $st !== 'revoked')
    @if (! $open)
      <div class="notice">Pendaftaran kontributor <b>belum dibuka</b>: Perjanjian Kontributor masih disiapkan. Silakan kembali lagi nanti.</div>
    @elseif ($needsVerify)
      <div class="notice"><b>Verifikasi email Anda dulu.</b> Formulir kontributor terbuka setelah email {{ $user->email }} terverifikasi.
        <form method="post" action="/email/verifikasi" style="margin-top:10px">@csrf<button class="btn sm">Kirim tautan verifikasi</button></form></div>
    @else
      <form class="card" method="post" action="/kontribusi" id="apply">@csrf
        <h2 class="h2">Daftar jadi kontributor</h2>
        <label>Nama lengkap<input type="text" name="full_name" value="{{ old('full_name', $prefill['full_name']) }}" required maxlength="100" autocomplete="name"></label>
        @php($prog = old('program', $prefill['program_id'] ?: ($prefill['program_other'] ? 'lainnya' : '')))
        <label>Program studi di UT
          <select name="program" required data-prog>
            <option value="">Pilih program studi</option>
            @foreach ($programs as $faculty => $list)
              <optgroup label="{{ $faculty }}">@foreach ($list as $p)<option value="{{ $p->id }}" @selected((string) $prog === (string) $p->id)>{{ $p->name }}</option>@endforeach</optgroup>
            @endforeach
            <option value="lainnya" @selected($prog === 'lainnya')>Lainnya (belum ada di daftar)</option>
          </select></label>
        <label data-other @if ($prog !== 'lainnya') hidden @endif>Nama program studi<input type="text" name="program_other" value="{{ old('program_other', $prefill['program_other']) }}" maxlength="120"></label>
        <label>Semester
          <select name="semester" required><option value="">Pilih semester</option>
            @for ($i = 1; $i <= 14; $i++)<option value="{{ $i }}" @selected((int) old('semester', $prefill['semester']) === $i)>Semester {{ $i }}</option>@endfor
          </select></label>
        <label>Ketik ulang email akun Anda<input type="email" name="contact_email" value="{{ old('contact_email') }}" required autocomplete="off" placeholder="{{ $user->email }}">
          <span class="note">Harus sama dengan email akun. Dipakai admin untuk menghubungi Anda soal permohonan.</span></label>
        <label><span>Nomor WhatsApp <span class="note" style="font-weight:400">(opsional)</span></span><input type="tel" name="whatsapp" value="{{ old('whatsapp', $prefill['whatsapp']) }}" inputmode="tel" placeholder="0812 3456 7890" autocomplete="tel">
          <span class="note">Hanya untuk dihubungi admin; tidak ditampilkan ke pengguna lain.</span></label>

        <div class="lbl">Mata kuliah yang ingin Anda kontribusikan <span class="note" style="font-weight:400">(opsional)</span></div>
        <input class="search" type="search" placeholder="Cari kode atau nama mata kuliah" data-filter aria-label="Cari mata kuliah">
        @php($picked = array_map('intval', old('course_ids', $prefill['course_ids'])))
        <div class="pick">
          @foreach ($courses as $c)
            <label class="chk" data-row="{{ strtolower($c->code.' '.$c->name) }}"><input type="checkbox" name="course_ids[]" value="{{ $c->id }}" @checked(in_array($c->id, $picked, true))> <span><b>{{ $c->code }}</b> · {{ $c->name }}</span></label>
          @endforeach
        </div>

        <label class="chk"><input type="checkbox" name="allow_recontact" value="1" @checked(old('allow_recontact'))> <span>Boleh hubungi saya lagi bila platform butuh kontributor untuk program studi atau MK saya. <span class="note">Bisa dicabut kapan saja. Tanpa izin ini, kontak Anda dihapus {{ config('kontributor.contact_retention_days') }} hari setelah permohonan diputuskan.</span></span></label>

        <div class="lbl">Perjanjian Kontributor <span class="note" style="font-weight:400">(versi {{ $agreementVersion }})</span></div>
        <div class="legal" tabindex="0" aria-label="Teks Perjanjian Kontributor">{{ $agreement }}</div>
        <label class="chk"><input type="checkbox" name="accept_tos" value="1" required @checked(old('accept_tos'))> <span>Saya menyetujui <a href="/syarat" target="_blank">Syarat &amp; Ketentuan</a> (versi {{ $tosVersion }}).</span></label>
        <label class="chk"><input type="checkbox" name="accept_agreement" value="1" required @checked(old('accept_agreement'))> <span>Saya sudah membaca dan menyetujui <b>Perjanjian Kontributor</b>, termasuk bahwa soal yang saya ajukan adalah soal latihan susunan saya sendiri, <b>bukan bocoran soal ujian</b>.</span></label>
        <p class="note">Kami tidak meminta NIM, akun, atau password UT, dan tidak memeriksa akses Anda ke perpustakaan UT.</p>
        <button class="btn">Ajukan permohonan</button>
      </form>
      <script>
      document.querySelector('[data-filter]')?.addEventListener('input',e=>{const q=e.target.value.toLowerCase().trim();document.querySelectorAll('.pick [data-row]').forEach(r=>r.hidden=q&&!r.dataset.row.includes(q))});
      const sel=document.querySelector('[data-prog]'),oth=document.querySelector('[data-other]');sel?.addEventListener('change',()=>{oth.hidden=sel.value!=='lainnya';oth.querySelector('input').required=sel.value==='lainnya'});
      </script>
    @endif
  @endif
@endif

@if ($hasConsent)
  <form method="post" action="/kontribusi/izin" class="note consent">@csrf Anda mengizinkan admin menghubungi Anda lagi. <button class="linkbtn">Cabut izin &amp; hapus kontak saya</button></form>
@endif

<h2 class="sect">Dibutuhkan kontributor</h2>
<p class="note" style="margin-top:-6px">Mata kuliah dan program studi yang belum punya bank soal lengkap. Angka menunjukkan jumlah mahasiswa yang menunggu (ditampilkan bila ≥ {{ $board['threshold'] }}).</p>
@if ($board['courses']->isEmpty() && $board['programs']->isEmpty())
  <p class="note">Saat ini belum ada kebutuhan baru.</p>
@else
  <div class="card opps">
    @foreach ($board['courses']->take(30) as $o)
      @php($n = \App\Support\Opportunities::publicCount($o->requests))
      <div class="row">
        <div class="t"><b>{{ $o->course->code }}</b> · {{ $o->course->name }}<br>
          <span class="note">{{ $o->ready }}/{{ $o->target }} soal siap @if ($n)· <b>{{ $n }} mahasiswa menunggu</b>@endif</span></div>
        @if ($isContributor && $approvedCourses !== null)
          @if ($approvedCourses->contains('id', $o->course->id))<span class="note">✓ Sudah boleh Anda susun</span>
          @elseif (in_array($o->course->id, $scopePending, true))<span class="note">Menunggu admin</span>
          @else<form method="post" action="/kontribusi/cakupan">@csrf<button class="btn sm ghost" name="course_id" value="{{ $o->course->id }}">Saya bisa bantu</button></form>@endif
        @elseif (! $isContributor)
          <a class="btn sm ghost" href="/kontribusi?mk={{ $o->course->id }}#apply">Saya bisa bantu</a>
        @endif
      </div>
    @endforeach
    @foreach ($board['programs'] as $o)
      @php($n = \App\Support\Opportunities::publicCount($o->requests))
      <div class="row">
        <div class="t"><b>{{ $o->program->name }}</b><br><span class="note">Program studi belum punya bank soal @if ($n)· <b>{{ $n }} mahasiswa menunggu</b>@endif</span></div>
        @if (! $isContributor)<a class="btn sm ghost" href="/kontribusi?prodi={{ $o->program->id }}#apply">Saya bisa bantu</a>@endif
      </div>
    @endforeach
  </div>
@endif
@endsection
