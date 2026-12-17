@props(['sesi'])
@php [$teks, $warna] = $sesi->labelStatus(); @endphp
<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium {{ $warna }}">{{ $teks }}</span>
