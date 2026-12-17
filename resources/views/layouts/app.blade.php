@php
    $user = auth()->user();
    $panel = $user->panelAktif();
    $namaPanel = \App\Models\User::PANEL_NAMA[$panel] ?? '';
    $inisial = mb_strtoupper(mb_substr($user->name, 0, 1));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul') · Ruang Hadir</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! \App\Support\Tema::css() !!}</style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased" x-data="{ menu: false }">
    <div x-show="menu" x-cloak @click="menu = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-white transition-transform lg:translate-x-0 lg:shadow-none lg:ring-1 lg:ring-slate-200"
           :class="menu && '!translate-x-0 shadow-lg'">
        <div class="flex items-center gap-3 bg-brand px-4 py-5 text-white">
            <span class="grid h-11 w-11 place-items-center rounded-full bg-white/20 text-lg font-semibold">{{ $inisial }}</span>
            <div class="min-w-0">
                <p class="truncate font-semibold">{{ $user->name }}</p>
                <p class="truncate text-sm text-white/80">{{ $namaPanel }}</p>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto p-3 text-sm">
            @foreach (\App\Support\Menu::untuk($panel) as $item)
                <a href="{{ route($item['rute']) }}" @class(['flex items-center gap-3 rounded-lg px-3 py-2.5', 'bg-brand/10 font-semibold text-brand' => request()->routeIs($item['rute']), 'hover:bg-slate-100' => ! request()->routeIs($item['rute'])])>
                    <x-ikon :nama="$item['ikon']"/> {{ $item['label'] }}
                </a>
            @endforeach

            @if (count($user->panelTersedia()) > 1)
                <p class="mt-4 px-3 pb-1 text-xs font-semibold uppercase text-slate-400">Pindah tampilan</p>
                @foreach ($user->panelTersedia() as $pilihan)
                    @continue($pilihan === $panel)
                    <form method="POST" action="{{ route('panel.ganti', ['panel' => $pilihan]) }}">
                        @csrf
                        <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left hover:bg-slate-100">
                            <x-ikon nama="orang"/> {{ \App\Models\User::PANEL_NAMA[$pilihan] }}
                        </button>
                    </form>
                @endforeach
            @endif

            <p class="mt-4 px-3 pb-1 text-xs font-semibold uppercase text-slate-400">Lainnya</p>
            <a href="{{ \App\Support\AlamatSiakad::untuk($sekolah) }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-slate-100">
                <x-ikon nama="orang"/> Profil (SIAKAD)
            </a>
            {{-- Logout dilakukan SIAKAD; token CSRF berlaku karena session-nya sama. --}}
            <form method="POST" action="{{ \App\Support\AlamatSiakad::untuk($sekolah, 'logout') }}">
                @csrf
                <input type="hidden" name="redirect" value="{{ route('beranda') }}">
                <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-red-600 hover:bg-red-50">
                    <x-ikon nama="keluar"/> Keluar
                </button>
            </form>
        </nav>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-3">
            <button type="button" class="lg:hidden" @click="menu = true" aria-label="Buka menu"><x-ikon nama="menu" class="h-6 w-6"/></button>
            <div class="min-w-0 flex-1">
                <h1 class="truncate font-semibold">@yield('judul')</h1>
                <p class="truncate text-xs text-slate-400">{{ $sekolah->nama }}</p>
            </div>
            <p class="hidden text-xs text-slate-400 sm:block">Ruang Hadir / @yield('judul')</p>
            @php $pengaturanHadir = \App\Support\Pengaturan::ambil(); @endphp
            @if ($pengaturanHadir->jaringan_aktif)
                @php $diSekolah = \App\Support\JaringanSekolah::mencakup($pengaturanHadir, request()->ip()); @endphp
                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $diSekolah ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $diSekolah ? 'Di jaringan sekolah' : 'Di luar jaringan sekolah' }}</span>
            @endif
            <span class="grid h-9 w-9 place-items-center rounded-full bg-brand text-sm font-semibold text-white">{{ $inisial }}</span>
        </header>

        <main class="space-y-4 p-4 lg:p-6">
            @if ($bacaSaja ?? false)
                <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">Langganan sekolah tidak aktif: data hanya bisa dibaca.</p>
            @endif
            @foreach (['pesan_sukses' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'pesan_galat' => 'bg-red-50 text-red-800 ring-red-200'] as $kunci => $warna)
                @if (session($kunci))
                    <p role="status" class="rounded-lg px-4 py-3 text-sm ring-1 {{ $warna }}">{{ session($kunci) }}</p>
                @endif
            @endforeach

            @yield('isi')
        </main>
    </div>
</body>
</html>
