@extends('layouts.app')
@section('judul', 'Riwayat Kehadiran')

@section('isi')
    @include('siswa._bulan')

    @if ($ringkas)
        <dl class="grid grid-cols-3 gap-2 sm:grid-cols-6">
            @foreach (['Hadir' => $ringkas['hadir'], 'Terlambat' => $ringkas['terlambat'], 'Izin' => $ringkas['izin'], 'Sakit' => $ringkas['sakit'], 'Alpa' => $ringkas['alpa'], 'Kehadiran' => $ringkas['persen'].'%'] as $label => $nilai)
                <div class="rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200"><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="text-xl font-semibold">{{ $nilai }}</dd></div>
            @endforeach
        </dl>
    @endif

    <x-kartu judul="Per Jam Pelajaran" ikon="kalender">
        @forelse ($sesi as $s)
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                <span>{{ $s->tanggal->translatedFormat('D, d M') }} · {{ substr($s->jam_mulai, 0, 5) }} · {{ $s->mapel?->mapel_nama }}</span>
                <span class="font-medium">{{ ucfirst($daftar[$s->id]) }}</span>
            </div>
        @empty
            <x-kosong ikon="kalender" pesan="Belum ada catatan kehadiran pada bulan ini."/>
        @endforelse
    </x-kartu>
@endsection
