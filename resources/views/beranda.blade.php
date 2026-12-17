@extends('layouts.app')
@section('judul', 'Beranda')

@section('isi')
    <div class="grid items-start gap-4 lg:grid-cols-2">
        @if ($panel === 'guru')
            @include('sesi._daftar-guru')

            @isset($pengajuan)
                <x-kartu judul="Pengajuan Izin" ikon="dokumen" :lihat="route('wali.izin')">
                    @forelse ($pengajuan as $izin)
                        @include('izin-siswa._kartu-izin', ['putuskan' => true])
                    @empty
                        <x-kosong pesan="Tidak ada pengajuan yang menunggu."/>
                    @endforelse
                </x-kartu>
            @endisset
        @elseif (in_array($panel, ['siswa', 'ortu'], true))
            <x-kartu judul="Izin Tidak Masuk" ikon="dokumen">
                <p class="mb-3 text-sm text-slate-500">Ajukan izin atau sakit langsung ke wali kelas.</p>
                <a href="{{ route($panel.'.izin') }}" class="block rounded-lg bg-brand px-4 py-2.5 text-center font-semibold text-white">Ajukan Izin</a>
            </x-kartu>
        @elseif (in_array($panel, ['kepsek', 'admin'], true))
            <x-kartu judul="Pantauan Hari Ini" ikon="kalender" :lihat="route('pantauan')">
                <p class="mb-3 text-sm text-slate-500">Guru yang sudah masuk kelas dan kehadiran siswa, langsung.</p>
                <a href="{{ route('pantauan') }}" class="block rounded-lg bg-brand px-4 py-2.5 text-center font-semibold text-white">Buka Pantauan</a>
            </x-kartu>
        @else
            <x-kartu judul="Ruang Hadir" ikon="rumah">
                <x-kosong pesan="Belum ada informasi untuk ditampilkan."/>
            </x-kartu>
        @endif
    </div>
@endsection
