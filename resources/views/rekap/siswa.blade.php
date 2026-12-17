@extends('layouts.app')
@section('judul', $judul)

@section('isi')
    @include('rekap._saring')

    @php $perhatian = $daftar->where('perhatian', true)->sortByDesc('alpa'); @endphp
    @if ($perhatian->isNotEmpty())
        <x-kartu judul="Perlu Perhatian" ikon="grafik">
            <ul class="flex flex-wrap gap-2 text-sm">
                @foreach ($perhatian as $s)
                    <li class="rounded-full bg-red-100 px-3 py-1 text-red-800">{{ $s['nama'] }} · {{ $s['rombel'] }} · alpa {{ $s['alpa'] }}×</li>
                @endforeach
            </ul>
        </x-kartu>
    @endif

    <x-kartu judul="Kehadiran Siswa" ikon="orang">
        @if ($daftar->isEmpty())
            <x-kosong ikon="orang" pesan="Belum ada data pada rentang ini."/>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b border-slate-200 text-left">
                        @foreach (['Siswa', 'Rombel', 'H', 'T', 'I', 'S', 'A', 'Hadir'] as $k) <th class="px-2 py-2">{{ $k }}</th> @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($daftar as $s)
                            <tr class="border-b border-slate-100 last:border-0">
                                <td class="px-2 py-2">{{ $s['nama'] }}</td>
                                <td class="px-2 py-2">{{ $s['rombel'] }}</td>
                                @foreach (['hadir', 'terlambat', 'izin', 'sakit', 'alpa'] as $k) <td class="px-2 py-2">{{ $s[$k] }}</td> @endforeach
                                <td class="px-2 py-2 font-semibold">{{ $s['persen'] === null ? '–' : $s['persen'].'%' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-slate-400">Angka = jumlah sesi. Persentase dihitung dari sesi yang sudah dicek guru.</p>
        @endif
    </x-kartu>
@endsection
