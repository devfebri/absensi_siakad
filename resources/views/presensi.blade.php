@extends('layouts.app')
@section('judul', 'Presensi '.$sesi->rombel?->nama_kelas)

@section('isi')
    <x-kartu :judul="$sesi->mapel?->mapel_nama.' · '.$sesi->rombel?->nama_kelas" ikon="kalender">
        <div class="flex items-center justify-between gap-2 text-sm">
            <span>{{ $sesi->tanggal->translatedFormat('l, d F Y') }} · {{ substr($sesi->jam_mulai, 0, 5) }}–{{ substr($sesi->jam_selesai, 0, 5) }}</span>
            <x-lencana :sesi="$sesi"/>
        </div>
    </x-kartu>

    @if (request()->routeIs('admin.sesi.presensi'))
        <form method="POST" action="{{ route('admin.sesi.kunci', ['sesi' => $sesi->id]) }}" class="flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
            @csrf
            <x-ikon nama="gembok" class="h-5 w-5 text-brand"/>
            @if ($sesi->terkunci())
                <span class="text-sm">Sesi terkunci.</span>
                <input name="alasan" required maxlength="255" placeholder="Alasan membuka kunci (wajib)" class="min-w-40 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button name="aksi" value="buka" class="rounded-lg border border-brand px-4 py-2 text-sm font-semibold text-brand">Buka kunci</button>
            @else
                <span class="flex-1 text-sm">Sesi belum terkunci.</span>
                <button name="aksi" value="kunci" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white">Kunci sesi ini</button>
            @endif
        </form>
    @endif

    @if ($data === null)
        <x-kosong ikon="kalender" pesan="Kelas belum dimulai."/>
    @else
        <div x-data="presensi({{ \Illuminate\Support\Js::from($data) }})" class="space-y-3">
            @unless ($data['bolehUbah'])
                <p class="rounded-lg bg-slate-200 px-4 py-3 text-sm">{{ $sesi->terkunci() ? 'Presensi sudah dikunci admin.' : 'Presensi ini hanya bisa dilihat.' }}</p>
            @endunless
            <p x-show="sesiHabis" x-cloak class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
                Sesi login habis. <button type="button" @click="location.reload()" class="font-semibold underline">Muat ulang</button> lalu masuk kembali; ketukan yang belum terkirim tidak hilang.
            </p>

            <div class="sticky top-16 z-10 space-y-2 rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
                <p class="text-sm font-semibold" x-text="ringkasan" aria-live="polite"></p>
                <p x-show="gangguan" x-cloak class="text-xs text-amber-700">
                    Koneksi bermasalah, <span x-text="antrean.length"></span> perubahan menunggu dikirim.
                    <button type="button" @click="kirim()" class="font-semibold underline">Coba lagi</button>
                </p>
                <div class="flex gap-2">
                    <input type="search" x-model="cari" placeholder="Cari nama" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @if ($data['bolehUbah'])
                        <button type="button" @click="semuaHadir()" :disabled="jumlah(null) === 0" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:bg-slate-200 disabled:text-slate-400">Semua Hadir</button>
                    @endif
                </div>
            </div>

            <template x-if="siswa.length === 0">
                <x-kosong ikon="orang" pesan="Belum ada siswa di rombel ini. Penempatan siswa diatur di SIAKAD."/>
            </template>

            <ul class="space-y-2">
                <template x-for="s in tampil" :key="s.id">
                    <li class="rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
                        <div class="mb-2 flex items-center gap-2">
                            <p class="min-w-0 flex-1 truncate font-medium" x-text="s.nama"></p>
                            <span x-show="s.izin" title="Izin disetujui wali kelas" class="text-sky-600"><x-ikon nama="dokumen" class="h-4 w-4"/></span>
                            <span x-show="s.menunggu" class="rounded-full bg-amber-100 px-2 text-xs text-amber-800">izin menunggu</span>
                            <span class="text-xs" role="status">
                                <span x-show="keadaan(s) === 'tersimpan'" class="text-emerald-600">✓ tersimpan</span>
                                <span x-show="keadaan(s) === 'menyimpan'" class="text-slate-400">menyimpan…</span>
                                <button type="button" x-show="keadaan(s) === 'gagal'" @click="kirim()" class="font-semibold text-red-600 underline">gagal, coba lagi</button>
                                <span x-show="keadaan(s) === 'ditolak'" class="text-red-600" x-text="galat[s.id]"></span>
                            </span>
                        </div>

                        <div class="grid grid-cols-5 gap-1.5">
                            <template x-for="(huruf, kode) in status" :key="kode">
                                <button type="button" x-text="huruf" @click="tandai(s, kode)" :disabled="!bolehUbah" :aria-pressed="s.status === kode" :aria-label="kode"
                                        class="h-12 rounded-lg border text-lg font-bold"
                                        :class="s.status === kode
                                            ? { hadir: 'bg-emerald-600 border-emerald-600 text-white', terlambat: 'bg-orange-500 border-orange-500 text-white', izin: 'bg-blue-600 border-blue-600 text-white', sakit: 'bg-amber-500 border-amber-500 text-white', alpa: 'bg-red-600 border-red-600 text-white' }[kode]
                                            : 'border-slate-300 text-slate-500'"></button>
                            </template>
                        </div>

                        <div x-show="item.length && ['hadir', 'terlambat'].includes(s.status)" class="mt-2 flex flex-wrap items-center gap-1.5">
                            <span class="text-xs text-slate-400">Tidak lengkap:</span>
                            <template x-for="i in item" :key="i.kode">
                                <button type="button" x-text="i.nama" @click="ubahPakaian(s, i.kode)" :disabled="!bolehUbah" :aria-pressed="s.kurang.includes(i.kode)"
                                        class="rounded-full border px-2.5 py-1 text-xs"
                                        :class="s.kurang.includes(i.kode) ? 'border-red-600 bg-red-600 text-white' : 'border-slate-300 text-slate-500'"></button>
                            </template>
                        </div>
                    </li>
                </template>
            </ul>
        </div>
    @endif

    @if ($sesi->status === 'dimulai' && $sesi->guru_pengajar_id === auth()->user()->guru?->id && ! $sesi->terkunci())
        <x-kartu judul="Jurnal Singkat (opsional)" ikon="dokumen">
            <form method="POST" action="{{ route('guru.sesi.jurnal', ['sesi' => $sesi->id]) }}" class="space-y-2">
                @csrf
                <textarea name="jurnal" maxlength="500" rows="3" placeholder="Materi yang diajarkan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('jurnal', $sesi->jurnal) }}</textarea>
                <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white">Simpan Jurnal</button>
            </form>
        </x-kartu>
    @elseif ($sesi->jurnal)
        <x-kartu judul="Jurnal" ikon="dokumen"><p class="text-sm">{{ $sesi->jurnal }}</p></x-kartu>
    @endif
@endsection
