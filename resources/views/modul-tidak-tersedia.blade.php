@extends('layouts.polos')
@section('judul', 'Presensi belum tersedia')
@section('isi')
    <p class="text-sm text-slate-500">Fitur presensi tidak termasuk dalam paket langganan sekolah Anda. Hubungi admin sekolah untuk meningkatkan paket.</p>
    <a class="mt-4 inline-block text-sm font-medium text-blue-800 underline" href="{{ \App\Support\AlamatSiakad::untuk($sekolah) }}">Kembali ke SIAKAD</a>
@endsection
