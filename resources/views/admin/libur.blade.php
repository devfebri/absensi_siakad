@extends('layouts.app')
@section('judul', 'Hari Libur')

@php $input = 'mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm'; @endphp

@section('isi')
    <x-kartu judul="Tambah Hari Libur" ikon="kalender">
        <form method="POST" action="{{ route('admin.libur.simpan') }}" class="flex flex-wrap items-end gap-2">
            @csrf
            <label class="text-sm">Mulai <input type="date" name="mulai" required value="{{ old('mulai') }}" class="{{ $input }}"></label>
            <label class="text-sm">Sampai <input type="date" name="selesai" required value="{{ old('selesai') }}" class="{{ $input }}"></label>
            <label class="min-w-48 flex-1 text-sm">Keterangan <input name="keterangan" required maxlength="150" value="{{ old('keterangan') }}" class="w-full {{ $input }}"></label>
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white">Simpan</button>
        </form>
        <p class="mt-2 text-xs text-slate-500">Sesi pada tanggal libur tidak dihitung dalam rekap. Sesi yang sudah dimulai tidak diubah.</p>
    </x-kartu>

    <x-kartu judul="Daftar Hari Libur" ikon="kalender">
        @forelse ($daftar as $l)
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                <div>
                    <p class="font-medium">{{ $l->keterangan }}</p>
                    <p class="text-slate-500">{{ $l->tanggal_mulai->translatedFormat('d M Y') }}@if (! $l->tanggal_mulai->isSameDay($l->tanggal_selesai)) – {{ $l->tanggal_selesai->translatedFormat('d M Y') }}@endif</p>
                </div>
                <form method="POST" action="{{ route('admin.libur.hapus', ['libur' => $l->id]) }}" onsubmit="return confirm('Hapus hari libur ini?')">
                    @csrf
                    <button class="rounded-lg border border-red-300 px-3 py-1.5 text-red-700">Hapus</button>
                </form>
            </div>
        @empty
            <x-kosong ikon="kalender" pesan="Belum ada hari libur."/>
        @endforelse
    </x-kartu>
@endsection
