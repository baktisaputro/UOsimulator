{{-- Email pemberitahuan UO Simulator: bahasa Indonesia formal (PRD §4.11 A8), tampilan sama dengan situs. --}}
<x-mail::message>
@if (! empty($greeting))
# {{ $greeting }}
@else
# Pemberitahuan UO Simulator
@endif

@foreach ($introLines as $line)
{{ $line }}

@endforeach

@isset($actionText)
<x-mail::button :url="$actionUrl" color="primary">
{{ $actionText }}
</x-mail::button>
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach

@if (! empty($salutation))
{{ $salutation }}
@else
Salam,<br>
Tim UO Simulator
@endif

@isset($actionText)
<x-slot:subcopy>
Bila tombol "{{ $actionText }}" tidak berfungsi, salin alamat berikut ke browser Anda: <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
