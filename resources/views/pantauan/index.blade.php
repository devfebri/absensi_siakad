@extends('layouts.app')
@section('judul', 'Pantauan Hari Ini')

@section('isi')
    <div x-data="segarkan(30000)">
        <p x-show="gagal" x-cloak class="mb-3 rounded-lg bg-amber-50 px-4 py-2 text-sm text-amber-800">Tidak bisa memperbarui data. Yang tampil mungkin sudah lama.</p>
        <div x-ref="isi" class="space-y-4">
            @include('pantauan._isi')
        </div>
    </div>
@endsection
