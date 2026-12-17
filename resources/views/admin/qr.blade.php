@extends('layouts.app')
@section('judul', 'Cetak QR Ruang')

@section('isi')
    @unless ($aktif)
        <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">Scan QR belum diwajibkan. Setelah QR ditempel, aktifkan di <a href="{{ route('admin.pengaturan') }}" class="underline">Pengaturan</a>.</p>
    @endunless

    <x-kartu judul="QR per Rombel" ikon="qr">
        @if ($rombel->isEmpty())
            <x-kosong ikon="qr" pesan="Belum ada rombel pada tahun ajaran aktif."/>
        @else
            <a href="{{ route('admin.qr.cetak') }}" class="mb-3 block rounded-lg bg-brand px-4 py-2.5 text-center font-semibold text-white">Unduh PDF semua rombel</a>
            @foreach ($rombel as $r)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                    <p class="font-medium">{{ $r->nama_kelas }} <span class="font-normal text-slate-400">versi {{ $versi[$r->id] ?? 1 }}</span></p>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.qr.cetak', ['rombel' => $r->id]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5">PDF</a>
                        <form method="POST" action="{{ route('admin.qr.ganti', ['rombel' => $r->id]) }}" onsubmit="return confirm('Ganti QR? QR yang sudah tertempel tidak berlaku lagi.')">
                            @csrf
                            <button class="rounded-lg border border-red-300 px-3 py-1.5 text-red-700">Ganti QR</button>
                        </form>
                    </div>
                </div>
            @endforeach
        @endif
    </x-kartu>
@endsection
