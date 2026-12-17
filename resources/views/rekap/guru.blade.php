@extends('layouts.app')
@section('judul', 'Rekap Guru')

@section('isi')
    @include('rekap._saring')

    <x-kartu judul="Keterlaksanaan Mengajar" ikon="orang">
        @if ($daftar->isEmpty())
            <x-kosong pesan="Belum ada data pada rentang ini."/>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b border-slate-200 text-left">
                        @foreach (['Guru', 'Terjadwal', 'Mengajar', 'Terlambat', 'Kosong', 'Izin', 'Menggantikan', 'Belum diisi', 'Terlaksana'] as $k) <th class="px-2 py-2 whitespace-nowrap">{{ $k }}</th> @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($daftar as $g)
                            <tr class="border-b border-slate-100 last:border-0">
                                <td class="px-2 py-2"><a class="font-medium text-brand underline" href="{{ request()->fullUrlWithQuery(['guru' => $g['id']]) }}#rincian">{{ $g['nama'] }}</a></td>
                                <td class="px-2 py-2">{{ $g['terjadwal'] }}</td>
                                <td class="px-2 py-2">{{ $g['mengajar'] }}</td>
                                <td class="px-2 py-2 whitespace-nowrap">{{ $g['terlambat'] }}× ({{ $g['menit'] }} mnt)</td>
                                <td class="px-2 py-2">{{ $g['kosong'] }}</td>
                                <td class="px-2 py-2">{{ $g['izin'] }}</td>
                                <td class="px-2 py-2">{{ $g['menggantikan'] }}</td>
                                <td class="px-2 py-2">{{ $g['belum_diisi'] }}</td>
                                <td class="px-2 py-2 font-semibold">{{ $g['persen'] === null ? '–' : $g['persen'].'%' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-slate-400">Satuan jam pelajaran (JP), kecuali "Terlambat" (kali) dan "Belum diisi" (sesi). Terlaksana = JP terjadwal yang diajar guru itu sendiri.</p>
        @endif
    </x-kartu>

    @if ($rinci)
        <x-kartu judul="Sesi {{ $rinci->nama_guru }}" ikon="kalender" id="rincian">
            @forelse ($sesiRinci as $s)
                <a href="{{ route('pantauan.sesi', ['sesi' => $s->id]) }}" class="flex items-center justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0 hover:bg-slate-50">
                    <span>{{ $s->tanggal->translatedFormat('D, d M') }} · {{ substr($s->jam_mulai, 0, 5) }} · {{ $s->rombel?->nama_kelas }} · {{ $s->mapel?->mapel_nama }}
                        @if ($s->guru_terjadwal_id !== $rinci->id) <em class="text-slate-500">(menggantikan)</em>
                        @elseif ($s->guru_pengajar_id && $s->guru_pengajar_id !== $rinci->id) <em class="text-slate-500">(diajar pengganti)</em> @endif
                    </span>
                    <x-lencana :sesi="$s"/>
                </a>
            @empty
                <x-kosong pesan="Tidak ada sesi."/>
            @endforelse
        </x-kartu>
    @endif
@endsection
