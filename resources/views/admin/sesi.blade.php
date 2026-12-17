@extends('layouts.app')
@section('judul', 'Sesi Kelas')

@section('isi')
    <form method="GET" class="flex flex-wrap items-end gap-2">
        <label class="text-sm">Tanggal
            <input type="date" name="tanggal" value="{{ $tanggal->toDateString() }}" max="{{ today()->addDays(14)->toDateString() }}" class="block rounded-lg border border-slate-300 bg-white px-3 py-2">
        </label>
        <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
    </form>

    <x-kartu :judul="$tanggal->translatedFormat('l, d F Y')" ikon="kalender">
        @if ($daftar->isEmpty())
            <x-kosong ikon="kalender" pesan="Tidak ada sesi pada tanggal ini."/>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($daftar as $sesi)
                    <li class="py-3" x-data="{ buka: false }">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold">{{ substr($sesi->jam_mulai, 0, 5) }} · {{ $sesi->rombel?->nama_kelas }} · {{ $sesi->mapel?->mapel_nama }}</p>
                                <p class="text-sm text-slate-500">{{ $sesi->guruTerjadwal?->nama_guru ?? 'Belum ada guru' }}
                                    @if ($sesi->guruPengganti) · pengganti ditunjuk: {{ $sesi->guruPengganti->nama_guru }} @endif
                                    @if ($sesi->guruPengajar && $sesi->guru_pengajar_id !== $sesi->guru_terjadwal_id) · diganti oleh {{ $sesi->guruPengajar->nama_guru }} @endif
                                </p>
                                @isset($tanda[$sesi->id])
                                    <p class="text-sm font-medium text-amber-700">{{ $tanda[$sesi->id] }}</p>
                                @endisset
                                @if ($sesi->status === 'dimulai')
                                    <a href="{{ route('admin.sesi.presensi', ['sesi' => $sesi->id]) }}" class="text-sm font-medium text-brand underline">Lihat / koreksi presensi</a>
                                @endif
                            </div>
                            <div class="text-right">
                                <x-lencana :sesi="$sesi"/>
                                @if ($sesi->status !== 'dimulai')
                                    <button type="button" @click="buka = ! buka" class="mt-1 block w-full text-right text-sm font-medium text-brand">Kelola</button>
                                @endif
                            </div>
                        </div>

                        @if ($sesi->status !== 'dimulai')
                            <div x-show="buka" x-cloak class="mt-3 grid gap-3 rounded-lg bg-slate-50 p-3 lg:grid-cols-3">
                                <form method="POST" action="{{ route('admin.sesi.pengganti', ['sesi' => $sesi->id]) }}" class="space-y-2">
                                    @csrf
                                    <p class="text-xs font-semibold uppercase text-slate-500">Tunjuk pengganti</p>
                                    <select name="guru_id" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
                                        <option value="">(tanpa pengganti)</option>
                                        @foreach ($guru as $g)
                                            <option value="{{ $g->id }}" @selected($sesi->guru_pengganti_id === $g->id)>{{ $g->nama_guru }}</option>
                                        @endforeach
                                    </select>
                                    <button class="rounded-lg border border-brand px-3 py-1.5 text-sm font-semibold text-brand">Simpan</button>
                                </form>

                                @if ($sesi->waktuMulai()->isPast())
                                    <form method="POST" action="{{ route('admin.sesi.bukakan', ['sesi' => $sesi->id]) }}" class="space-y-2">
                                        @csrf
                                        <p class="text-xs font-semibold uppercase text-slate-500">Bukakan kelas</p>
                                        <select name="guru_id" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
                                            <option value="">Guru penanggung jawab</option>
                                            @foreach ($guru as $g)
                                                <option value="{{ $g->id }}">{{ $g->nama_guru }}</option>
                                            @endforeach
                                        </select>
                                        <input name="alasan" required maxlength="255" placeholder="Alasan (wajib)" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
                                        <button class="rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold text-white">Bukakan</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('admin.sesi.libur', ['sesi' => $sesi->id]) }}" class="space-y-2">
                                    @csrf
                                    <p class="text-xs font-semibold uppercase text-slate-500">Tandai libur</p>
                                    <input name="alasan" required maxlength="255" placeholder="Alasan (wajib)" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
                                    <button class="rounded-lg border border-slate-400 px-3 py-1.5 text-sm font-semibold">Liburkan</button>
                                </form>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-kartu>
@endsection
