<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
Anda menerima email ini karena memiliki akun {{ config('app.name') }}. Atur jenis email yang Anda terima di [Pengaturan pemberitahuan]({{ url('/pengaturan/notifikasi') }}).<br>
{{ config('app.name') }} adalah alat belajar mandiri dan bukan layanan resmi Universitas Terbuka.
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
