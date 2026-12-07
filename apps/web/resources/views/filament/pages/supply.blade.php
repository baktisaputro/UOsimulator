<x-filament-panels::page>
<style>
.uo-tbl{width:100%;border-collapse:collapse;font-size:.875rem}
.uo-tbl th,.uo-tbl td{text-align:left;padding:.5rem .6rem;border-bottom:1px solid rgba(127,127,127,.18);vertical-align:top}
.uo-tbl th{font-weight:600;white-space:nowrap}.uo-tbl td.n,.uo-tbl th.n{text-align:right;font-variant-numeric:tabular-nums}
.uo-scroll{overflow-x:auto}.uo-mute{opacity:.65;font-size:.8rem}
.uo-pill{display:inline-block;padding:.05rem .5rem;border-radius:99px;font-size:.75rem;font-weight:600;background:#fbe9e7;color:#b3261e}
.uo-gap td{background:rgba(179,38,30,.05)}
</style>
<x-filament::section>
  <x-slot name="heading">Per mata kuliah</x-slot>
  <x-slot name="description">Kesenjangan = permintaan ≥ {{ $threshold }} dan belum ada kontributor. Target = jumlah soal ujian MK.</x-slot>
  <div class="uo-scroll"><table class="uo-tbl">
    <thead><tr><th>Mata kuliah</th><th class="n">Permintaan</th><th class="n">Kontributor</th><th class="n">Daftar tunggu</th><th class="n">Soal terbit / target</th><th></th></tr></thead>
    <tbody>
    @foreach ($rows as $r)
      <tr @class(['uo-gap' => $r->gap])>
        <td><b>{{ $r->course->code }}</b> · {{ $r->course->name }}@if ($r->programs)<br><span class="uo-mute">Diminta dari: {{ $r->programs }}</span>@endif</td>
        <td class="n">{{ $r->requests }}</td><td class="n">{{ $r->contributors }}</td><td class="n">{{ $r->waitlisted }}</td>
        <td class="n">{{ $r->ready }} / {{ $r->target }}</td>
        <td>@if ($r->gap)<span class="uo-pill">Kesenjangan</span>@endif</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</x-filament::section>
<x-filament::section>
  <x-slot name="heading">Program studi tanpa bank soal</x-slot>
  @if ($programs->isEmpty())
    <p class="uo-mute">Belum ada permintaan untuk program studi tanpa bank soal.</p>
  @else
    <table class="uo-tbl"><thead><tr><th>Program studi</th><th class="n">Peminta</th></tr></thead><tbody>
      @foreach ($programs as $p)<tr><td>{{ $p->program->name }}</td><td class="n">{{ $p->requests }}</td></tr>@endforeach
    </tbody></table>
  @endif
  <p class="uo-mute" style="margin-top:.75rem">Pemohon di daftar tunggu bisa disaring per program studi dan MK di <a href="{{ \App\Filament\Resources\ContributorApplications\ContributorApplicationResource::getUrl('index') }}?filters[status][value]=waitlisted" style="text-decoration:underline">Permohonan Kontributor</a>.</p>
</x-filament::section>
<x-filament::section>
  <x-slot name="heading">Pencarian tanpa hasil di beranda (30 hari)</x-slot>
  <x-slot name="description">Kata kunci yang diketik pengunjung tetapi tidak cocok dengan MK mana pun. Dicatat tanpa identitas, sebagai petunjuk MK yang perlu ditambahkan.</x-slot>
  @if ($misses->isEmpty())
    <p class="uo-mute">Belum ada pencarian tanpa hasil.</p>
  @else
    <table class="uo-tbl"><thead><tr><th>Kata kunci</th><th class="n">Jumlah</th><th>Terakhir</th></tr></thead><tbody>
      @foreach ($misses as $m)<tr><td>{{ $m->term }}</td><td class="n">{{ $m->hits }}</td><td>{{ \Illuminate\Support\Carbon::parse($m->last_at)->diffForHumans() }}</td></tr>@endforeach
    </tbody></table>
  @endif
</x-filament::section>
</x-filament-panels::page>
