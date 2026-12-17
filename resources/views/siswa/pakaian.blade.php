@extends('layouts.app')
@section('judul', 'Catatan Pakaian')

@section('isi')
    @include('siswa._bulan')

    <x-kartu judul="Pakaian Tidak Lengkap" ikon="dokumen">
        @forelse ($sesi as $s)
            <div class="border-b border-slate-100 py-2 text-sm last:border-0">
                <p>{{ $s->tanggal->translatedFormat('D, d M') }} · {{ substr($s->jam_mulai, 0, 5) }} · {{ $s->mapel?->mapel_nama }}</p>
                <p class="text-red-600">{{ $catatan[$s->id]->map(fn ($p) => $item[$p->item] ?? $p->item)->implode(', ') }}</p>
            </div>
        @empty
            <x-kosong pesan="Tidak ada catatan pakaian pada bulan ini."/>
        @endforelse
    </x-kartu>
@endsection
