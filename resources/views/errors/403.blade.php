@extends('layouts.polos')
@section('judul', 'Akses ditolak')
@section('isi')
    <p class="text-sm text-slate-500">{{ $exception->getMessage() ?: 'Akses ditolak.' }}</p>
    {{-- Akun salah sekolah atau peran: tautan ke SIAKAD sekolah di URL untuk masuk dengan akun yang benar. --}}
    @if (request()->attributes->has('sekolah'))
        <a class="mt-4 inline-block text-sm font-medium text-blue-800 underline" href="{{ \App\Support\AlamatSiakad::untuk(request()->attributes->get('sekolah')) }}">Buka SIAKAD sekolah</a>
    @endif
@endsection
