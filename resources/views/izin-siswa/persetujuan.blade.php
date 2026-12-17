@extends('layouts.app')
@section('judul', 'Pengajuan Izin')

@section('isi')
    <x-kartu judul="Pengajuan Izin Siswa" ikon="dokumen">
        @forelse ($daftar as $izin)
            @include('izin-siswa._kartu-izin', ['putuskan' => true])
        @empty
            <x-kosong pesan="Belum ada pengajuan izin."/>
        @endforelse
        {{ $daftar->links() }}
    </x-kartu>
@endsection
