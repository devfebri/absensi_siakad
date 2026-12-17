@extends('layouts.app')
@section('judul', 'Status Pengajuan')

@section('isi')
    <x-kartu judul="Status Pengajuan" ikon="kalender">
        @forelse ($daftar as $izin)
            @include('izin-siswa._kartu-izin', ['putuskan' => false])
        @empty
            <x-kosong pesan="Belum ada pengajuan izin."/>
        @endforelse
        {{ $daftar->links() }}
    </x-kartu>
@endsection
