@extends('layouts.app')
@section('judul', 'Rekap Pakaian')

@section('isi')
    @include('rekap._saring')

    <x-kartu judul="Pakaian Tidak Lengkap" ikon="dokumen">
        @if ($daftar->isEmpty())
            <x-kosong pesan="Tidak ada catatan pakaian pada rentang ini."/>
        @else
            <p class="mb-3 text-sm text-slate-500">
                Per rombel: {{ $daftar->groupBy('rombel')->map(fn ($s, $nama) => ($nama ?: 'Tanpa rombel').' '.$s->sum('kali').'×')->implode(' · ') }}
            </p>
            @foreach ($daftar as $s)
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                    <div><p class="font-medium">{{ $s['nama'] }} <span class="font-normal text-slate-500">· {{ $s['rombel'] }}</span></p><p class="text-slate-500">{{ $s['item'] }}</p></div>
                    <span class="font-semibold whitespace-nowrap">{{ $s['kali'] }}×</span>
                </div>
            @endforeach
        @endif
    </x-kartu>
@endsection
