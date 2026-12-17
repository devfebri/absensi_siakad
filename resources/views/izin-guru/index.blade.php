@extends('layouts.app')
@section('judul', 'Izin Guru')

@section('isi')
    <x-kartu judul="Pengajuan Izin Guru" ikon="dokumen">
        @forelse ($daftar as $izin)
            <div class="border-b border-slate-100 py-3 last:border-0">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $izin->guru?->nama_guru }}</p>
                        @include('izin-guru._item')
                        <p class="text-xs text-slate-400">Diajukan {{ $izin->created_at->diffForHumans() }}</p>
                    </div>
                    <span class="text-sm font-medium">{{ ucfirst($izin->status) }}</span>
                </div>
                @if ($izin->status === 'diajukan')
                    <form method="POST" action="{{ route('izin-guru.putuskan', ['izin' => $izin->id]) }}" class="mt-2 flex flex-wrap gap-2">
                        @csrf
                        <input name="catatan" maxlength="255" placeholder="Catatan (opsional)" class="min-w-40 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button name="keputusan" value="setuju" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Setujui</button>
                        <button name="keputusan" value="tolak" class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">Tolak</button>
                    </form>
                @endif
            </div>
        @empty
            <x-kosong pesan="Belum ada pengajuan izin."/>
        @endforelse
        {{ $daftar->links() }}
    </x-kartu>

    @if ($guru->isNotEmpty())
        <x-kartu judul="Catat Izin untuk Guru" ikon="orang">
            <form method="POST" action="{{ route('izin-guru.ajukan') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <label class="block text-sm">Guru
                    <select name="guru_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                        @foreach ($guru as $g) <option value="{{ $g->id }}">{{ $g->nama_guru }}</option> @endforeach
                    </select>
                </label>
                @include('izin-guru._form')
                <button class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-white">Catat Izin</button>
            </form>
        </x-kartu>
    @endif
@endsection
