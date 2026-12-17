@extends('layouts.app')
@section('judul', 'Detail Sesi')

@section('isi')
    <a href="{{ route('pantauan') }}" class="text-sm font-medium text-brand underline">← Kembali ke pantauan</a>

    <x-kartu :judul="$sesi->mapel?->mapel_nama.' · '.$sesi->rombel?->nama_kelas" ikon="kalender">
        <dl class="grid gap-2 text-sm sm:grid-cols-2">
            @foreach ([
                'Tanggal' => $sesi->tanggal->translatedFormat('l, d F Y'),
                'Jam pelajaran' => substr($sesi->jam_mulai, 0, 5).'–'.substr($sesi->jam_selesai, 0, 5),
                'Guru terjadwal' => $sesi->guruTerjadwal?->nama_guru ?? '-',
                'Guru pengajar' => $sesi->guruPengajar?->nama_guru ?? '-',
                'Mulai mengajar' => $sesi->dimulai_pada?->format('H:i') ?? '-',
                'Alasan pengganti' => $sesi->alasan_pengganti,
                'Alasan admin' => $sesi->alasan_admin,
                'Jurnal' => $sesi->jurnal,
            ] as $label => $nilai)
                @if ($nilai)
                    <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="break-words">{{ $nilai }}</dd></div>
                @endif
            @endforeach
        </dl>
        <p class="mt-3"><x-lencana :sesi="$sesi"/> @if ($tanda) <span class="ml-2 text-sm font-semibold text-amber-700">{{ $tanda }}</span> @endif</p>
    </x-kartu>

    <x-kartu judul="Kehadiran Siswa" ikon="orang">
        @forelse ($siswa as $s)
            @php $status = $presensi->get($s->id)?->status; @endphp
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                <div>
                    <p>{{ $s->nama_siswa }}</p>
                    @if ($pakaian->has($s->id))
                        <p class="text-xs text-red-600">Tidak lengkap: {{ $pakaian[$s->id]->map(fn ($p) => $item[$p->item] ?? $p->item)->implode(', ') }}</p>
                    @endif
                </div>
                <span class="font-medium {{ $status ? '' : 'text-slate-400' }}">{{ $status ? ucfirst($status) : 'Belum dicek' }}</span>
            </div>
        @empty
            <x-kosong ikon="orang" pesan="Belum ada siswa di rombel ini."/>
        @endforelse
    </x-kartu>
@endsection
