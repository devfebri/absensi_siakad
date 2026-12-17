@extends('layouts.app')
@section('judul', 'Jadwal Mengajar')

@section('isi')
    <p class="text-sm text-slate-500">{{ now()->translatedFormat('l, d F Y') }} · Mulai Kelas dibuka {{ $pengaturan->jendela_menit }} menit sebelum sampai {{ $pengaturan->jendela_menit }} menit sesudah jam pelajaran.</p>
    <div class="grid items-start gap-4 lg:grid-cols-2">
        @include('sesi._daftar-guru')

        @if ($bisaDigantikan->isNotEmpty())
            <x-kartu judul="Gantikan Kelas Lain" ikon="orang">
                <ul class="divide-y divide-slate-100">
                    @foreach ($bisaDigantikan as $sesi)
                        @include('sesi._kartu', ['gantikan' => true])
                    @endforeach
                </ul>
            </x-kartu>
        @endif
    </div>
@endsection
