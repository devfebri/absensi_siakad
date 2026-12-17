@extends('layouts.app')
@section('judul', 'Izin Saya')

@section('isi')
    <x-kartu judul="Ajukan Izin" ikon="dokumen">
        <form method="POST" action="{{ route('guru.izin.ajukan') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @include('izin-guru._form')
            <button class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-white">Kirim Pengajuan</button>
        </form>
    </x-kartu>

    <x-kartu judul="Riwayat Pengajuan" ikon="kalender">
        @forelse ($daftar as $izin)
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-3 last:border-0">
                <div>@include('izin-guru._item')</div>
                <span class="text-sm font-medium">{{ ucfirst($izin->status) }}</span>
            </div>
        @empty
            <x-kosong pesan="Belum ada pengajuan izin."/>
        @endforelse
        {{ $daftar->links() }}
    </x-kartu>
@endsection
