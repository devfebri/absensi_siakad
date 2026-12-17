<x-kartu judul="Jadwal Mengajar Hari Ini" ikon="kalender" :lihat="request()->routeIs('beranda') ? route('guru.jadwal') : null">
    @if ($milik->isEmpty())
        <x-kosong ikon="kalender" pesan="Tidak ada jadwal mengajar hari ini."/>
    @else
        <ul class="divide-y divide-slate-100">
            @foreach ($milik as $sesi)
                @include('sesi._kartu', ['gantikan' => false])
            @endforeach
        </ul>
    @endif
</x-kartu>
