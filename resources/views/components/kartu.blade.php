@props(['judul', 'ikon' => 'dokumen', 'lihat' => null])
<section {{ $attributes->merge(['class' => 'rounded-xl bg-white shadow-sm ring-1 ring-slate-200']) }}>
    <header class="flex items-center gap-2 border-b border-slate-100 px-4 py-3">
        <x-ikon :nama="$ikon" class="h-5 w-5 text-brand"/>
        <h2 class="flex-1 font-semibold">{{ $judul }}</h2>
        @if ($lihat)
            <a href="{{ $lihat }}" class="text-sm font-medium text-brand hover:underline">Lihat semua</a>
        @endif
    </header>
    <div class="p-4">{{ $slot }}</div>
</section>
