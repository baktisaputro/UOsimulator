<x-filament-panels::page>
<style>
.uo-filters{display:flex;flex-wrap:wrap;gap:12px;align-items:end}
.uo-filters label{display:flex;flex-direction:column;gap:4px;font-size:.875rem;font-weight:500}
.uo-tbl{width:100%;border-collapse:collapse;font-size:.875rem}
.uo-tbl th,.uo-tbl td{text-align:left;padding:.5rem .6rem;border-bottom:1px solid rgba(127,127,127,.18);vertical-align:top}
.uo-tbl th{font-weight:600;white-space:nowrap}
.uo-tbl td.n,.uo-tbl th.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.uo-scroll{overflow-x:auto}
.uo-kpis{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(150px,1fr))}
.uo-kpi{border:1px solid rgba(127,127,127,.2);border-radius:.75rem;padding:.8rem 1rem}
.uo-kpi b{display:block;font-size:1.6rem;line-height:1.2}
.uo-kpi span{font-size:.8rem;opacity:.7}
.uo-bar{height:.55rem;border-radius:.3rem;background:rgba(127,127,127,.18);overflow:hidden;min-width:120px}
.uo-bar>i{display:block;height:100%;border-radius:.3rem}
.uo-mute{opacity:.65;font-size:.8rem}
.uo-pill{display:inline-block;padding:.05rem .5rem;border-radius:99px;font-size:.75rem;font-weight:600}
.ok{background:#e3f4ea;color:#1d7a4c}.mid{background:#fff4cc;color:#7a5600}.low{background:#fbe9e7;color:#b3261e}
</style>
@php
  $lvl = fn ($v) => $v === null ? '' : ($v >= 60 ? 'ok' : ($v >= $pass ? 'mid' : 'low'));
  $col = fn ($v) => $v >= 60 ? '#1d7a4c' : ($v >= $pass ? '#e0a000' : '#b3261e');
@endphp

<x-filament::section>
  <div class="uo-filters">
    <label>Mata kuliah
      <x-filament::input.wrapper><x-filament::input.select wire:model.live="course">
        <option value="">Semua mata kuliah</option>
        @foreach ($courses as $c)<option value="{{ $c->id }}">{{ $c->code }} · {{ $c->name }}</option>@endforeach
      </x-filament::input.select></x-filament::input.wrapper>
    </label>
    <label>Dari<x-filament::input.wrapper><x-filament::input type="date" wire:model.live.debounce.500ms="from" /></x-filament::input.wrapper></label>
    <label>Sampai<x-filament::input.wrapper><x-filament::input type="date" wire:model.live.debounce.500ms="to" /></x-filament::input.wrapper></label>
    <div style="display:flex;gap:6px">
      @foreach ([7 => '7 hari', 30 => '30 hari', 90 => '90 hari', 365 => '1 tahun'] as $d => $l)
        <x-filament::button size="sm" color="gray" wire:click="preset({{ $d }})">{{ $l }}</x-filament::button>
      @endforeach
    </div>
    <x-filament::loading-indicator class="h-5 w-5" wire:loading />
  </div>
</x-filament::section>

<div class="uo-kpis">
  <div class="uo-kpi"><b>{{ $overview['sessions'] }}</b><span>simulasi</span></div>
  <div class="uo-kpi"><b>{{ $overview['active_students'] }}</b><span>akun aktif</span></div>
  <div class="uo-kpi"><b>{{ $overview['avg_score'] ?? 'Belum ada' }}</b><span>rata-rata nilai</span></div>
  <div class="uo-kpi"><b>{{ $overview['pass_rate'] !== null ? $overview['pass_rate'].'%' : 'Belum ada' }}</b><span>simulasi mencapai batas minimum MK</span></div>
  <div class="uo-kpi"><b>{{ $overview['new_students'] }}</b><span>mahasiswa baru</span></div>
</div>

<x-filament::section heading="Ringkasan per mata kuliah">
  <div class="uo-scroll"><table class="uo-tbl">
    <thead><tr><th>MK</th><th class="n">Terdaftar</th><th class="n">Aktif</th><th class="n">Simulasi</th><th class="n">Rata-rata</th><th class="n">Lolos ambang</th><th>Modul terlemah</th></tr></thead>
    <tbody>
    @foreach ($perCourse as $c)
      <tr>
        <td><a href="#" wire:click.prevent="$set('course', '{{ $c['id'] }}')" style="font-weight:600">{{ $c['code'] }}</a><div class="uo-mute">{{ $c['name'] }}</div></td>
        <td class="n">{{ $c['students'] }}</td><td class="n">{{ $c['active'] }}</td><td class="n">{{ $c['sessions'] }}</td>
        <td class="n">@if ($c['avg_score'] !== null)<span class="uo-pill {{ $lvl($c['avg_score']) }}">{{ $c['avg_score'] }}</span>@else – @endif</td>
        <td class="n">{{ $c['pass_rate'] !== null ? $c['pass_rate'].'%' : 'Belum ada' }} <small style="opacity:.6">(≥{{ $c['min_score'] }}%)</small></td>
        <td>{{ $c['weakest'] ?? 'Belum ada' }}</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</x-filament::section>

@if ($selected)
  <x-filament::section heading="Penguasaan per modul · {{ $selected->code }}" description="Gabungan jawaban benar dari semua sesi pada periode ini.">
    @if (count($modules))
      <div class="uo-scroll"><table class="uo-tbl">
        <thead><tr><th>Modul</th><th style="width:40%">Penguasaan</th><th class="n">Benar</th></tr></thead>
        <tbody>@foreach ($modules as $m)
          <tr><td>M{{ $m['number'] }} · {{ $m['title'] }}</td>
              <td><div class="uo-bar"><i style="width:{{ $m['pct'] }}%;background:{{ $col($m['pct']) }}"></i></div></td>
              <td class="n">{{ $m['correct'] }}/{{ $m['total'] }} · {{ $m['pct'] }}%</td></tr>
        @endforeach</tbody>
      </table></div>
    @else <p class="uo-mute">Belum ada simulasi untuk MK ini pada periode tersebut.</p> @endif
  </x-filament::section>

  <x-filament::section heading="Soal tersulit · {{ $selected->code }}" description="Tingkat salah tertinggi (soal yang muncul minimal 3 kali). Kandidat untuk ditinjau ulang: kunci, pengecoh, atau pembahasannya.">
    @if (count($hardest))
      <div class="uo-scroll"><table class="uo-tbl">
        <thead><tr><th>ID</th><th>Soal</th><th class="n">Muncul</th><th class="n">Salah</th></tr></thead>
        <tbody>@foreach ($hardest as $q)
          <tr><td style="white-space:nowrap">@if ($q['question_id'])<a href="{{ \App\Filament\Resources\Questions\QuestionResource::getUrl('edit', ['record' => $q['question_id']]) }}" style="font-family:monospace">{{ $q['id'] }}</a>@else <span style="font-family:monospace">{{ $q['id'] }}</span> @endif<div class="uo-mute">{{ $q['module'] }} · {{ $q['type'] }}</div></td>
              <td>{{ $q['text'] }}</td><td class="n">{{ $q['seen'] }}</td><td class="n"><span class="uo-pill {{ $q['rate'] >= 70 ? 'low' : ($q['rate'] >= 40 ? 'mid' : 'ok') }}">{{ $q['rate'] }}%</span></td></tr>
        @endforeach</tbody>
      </table></div>
    @else <p class="uo-mute">Data belum cukup (setiap soal perlu muncul minimal 3 kali).</p> @endif
  </x-filament::section>
@endif

<x-filament::section heading="Progres mahasiswa" :description="$selected ? 'Hanya simulasi '.$selected->code.'.' : 'Semua mata kuliah.'">
  @if (count($students))
    <div class="uo-scroll"><table class="uo-tbl">
      <thead><tr><th>Mahasiswa</th><th class="n">Simulasi</th><th class="n">Rata-rata</th><th class="n">Terbaik</th><th class="n">Terakhir</th><th class="n">Tren</th><th>Aktivitas terakhir</th></tr></thead>
      <tbody>@foreach ($students as $s)
        <tr><td>{{ $s['name'] }}<div class="uo-mute">{{ $s['email'] }}</div></td>
          <td class="n">{{ $s['sessions'] }}</td>
          <td class="n"><span class="uo-pill {{ $lvl($s['avg_score']) }}">{{ $s['avg_score'] }}</span></td>
          <td class="n">{{ $s['best_score'] }}</td><td class="n">{{ $s['last_score'] }}</td>
          <td class="n">@if ($s['trend'] === null) Belum ada @else <span style="color:{{ $s['trend'] >= 0 ? '#1d7a4c' : '#b3261e' }}">{{ $s['trend'] >= 0 ? '+' : '' }}{{ $s['trend'] }}</span> @endif</td>
          <td>{{ $s['last_at']->diffForHumans() }}</td></tr>
      @endforeach</tbody>
    </table></div>
  @else <p class="uo-mute">Belum ada simulasi pada periode ini.</p> @endif
</x-filament::section>
</x-filament-panels::page>
