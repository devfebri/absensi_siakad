@props(['nama'])
@php
    $jalur = [
        'rumah' => 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
        'kalender' => 'M7 3v4M17 3v4M3 9h18M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z',
        'orang' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
        'dokumen' => 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6',
        'grafik' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
        'gembok' => 'M6 11h12v10H6zM8 11V7a4 4 0 018 0v4',
        'qr' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h3v3h-3zM20 17v3h-3',
        'roda' => 'M12 15a3 3 0 100-6 3 3 0 000 6zM19 12l2 1-2 4-2-1-2 1v3H9v-3l-2-1-2 1-2-4 2-1v-2L3 9l2-4 2 1 2-1V2h6v3l2 1 2-1 2 4-2 1z',
        'keluar' => 'M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10',
        'menu' => 'M4 6h16M4 12h16M4 18h16',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $jalur[$nama] ?? $jalur['dokumen'] }}"/>
</svg>
