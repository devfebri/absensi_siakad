@extends('layouts.app')
@section('judul', 'Ajukan Izin')

@section('isi')
    <x-kartu judul="Ajukan Izin" ikon="dokumen">
        @if ($anak->isEmpty())
            <x-kosong ikon="orang" pesan="Belum ada data anak yang terhubung. Hubungi admin sekolah."/>
        @else
            <form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2">
                @csrf
                @if (auth()->user()->panelAktif() === 'ortu')
                    <label class="text-sm sm:col-span-2">Anak
                        <select name="siswa_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                            @foreach ($anak as $a) <option value="{{ $a->id }}" @selected((int) old('siswa_id') === $a->id)>{{ $a->nama_siswa }}</option> @endforeach
                        </select>
                    </label>
                @endif
                <label class="text-sm sm:col-span-2">Jenis
                    <select name="jenis" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                        <option value="sakit" @selected(old('jenis') === 'sakit')>Sakit</option>
                        <option value="izin" @selected(old('jenis') === 'izin')>Izin</option>
                    </select>
                </label>
                <label class="text-sm">Mulai tanggal
                    <input type="date" name="mulai" required value="{{ old('mulai', today()->toDateString()) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <label class="text-sm">Sampai tanggal
                    <input type="date" name="selesai" required value="{{ old('selesai', today()->toDateString()) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <label class="text-sm sm:col-span-2">Keterangan
                    <textarea name="keterangan" required maxlength="500" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('keterangan') }}</textarea>
                </label>
                <label class="text-sm sm:col-span-2">Foto surat (opsional, gambar atau PDF, maks. 2 MB)
                    <input type="file" name="lampiran" accept="image/jpeg,image/png,image/webp,application/pdf" class="mt-1 w-full text-sm">
                </label>
                @if ($errors->any())
                    <ul class="text-sm text-red-600 sm:col-span-2">
                        @foreach ($errors->all() as $galat) <li>{{ $galat }}</li> @endforeach
                    </ul>
                @endif
                <button class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-white sm:col-span-2">Kirim Pengajuan</button>
            </form>
        @endif
    </x-kartu>

    @if ($daftar)
        <x-kartu judul="Status Pengajuan" ikon="kalender">
            @forelse ($daftar as $izin)
                @include('izin-siswa._kartu-izin', ['putuskan' => false])
            @empty
                <x-kosong pesan="Belum ada pengajuan izin."/>
            @endforelse
            {{ $daftar->links() }}
        </x-kartu>
    @endif
@endsection
