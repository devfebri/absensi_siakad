{{-- Satu sesi pada daftar guru. Variabel: $sesi, $pengaturan, $gantikan (bool), $tokenQr (opsional). --}}
@php
    $aktif = in_array($sesi->status, $gantikan ? ['terjadwal', 'guru_izin'] : ['terjadwal', 'kosong'], true) && $sesi->dalamJendela($pengaturan->jendela_menit);
    $perluPindai = $pengaturan->qr_aktif && empty($tokenQr);
@endphp
<li class="py-3 first:pt-0 last:pb-0">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="font-semibold">{{ $sesi->mapel?->mapel_nama }} · {{ $sesi->rombel?->nama_kelas }}</p>
            <p class="text-sm text-slate-500">{{ substr($sesi->jam_mulai, 0, 5) }}–{{ substr($sesi->jam_selesai, 0, 5) }}
                @if ($gantikan) · {{ $sesi->guruTerjadwal?->nama_guru ?? 'Belum ada guru' }} @endif
                @if ($sesi->guruPengganti) · diganti oleh {{ $sesi->guruPengganti->nama_guru }} @endif
            </p>
        </div>
        <x-lencana :sesi="$sesi"/>
    </div>

    @isset($tanda[$sesi->id])
        <p class="mt-1 text-sm font-medium text-amber-700">{{ $tanda[$sesi->id] }}</p>
    @endisset

    @if ($sesi->status === 'dimulai' && ! $gantikan)
        <a href="{{ route('guru.sesi', ['sesi' => $sesi->id]) }}" class="mt-2 block rounded-lg border border-brand px-4 py-2.5 text-center font-semibold text-brand">Isi Presensi</a>
    @elseif ($sesi->status !== 'libur')
        <form method="POST" action="{{ route('guru.sesi.mulai', ['sesi' => $sesi->id]) }}" class="mt-2 space-y-2"
              @if ($perluPindai) x-data="pindaiQr" @submit.prevent="pindai($el)" @endif>
            @csrf
            <input type="hidden" name="qr" value="{{ $tokenQr ?? '' }}">
            @if ($gantikan)
                <input type="text" name="alasan" required maxlength="255" placeholder="Alasan menggantikan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @endif
            <button @disabled(! $aktif) class="w-full rounded-lg bg-brand px-4 py-2.5 font-semibold text-white disabled:bg-slate-200 disabled:text-slate-400">
                {{ $gantikan ? 'Gantikan & Mulai' : 'Mulai Kelas' }}{{ $perluPindai ? ' (scan QR ruang)' : '' }}
            </button>
            @if ($perluPindai)
                <div x-show="memindai" x-cloak class="space-y-2">
                    <div id="pemindai-{{ $sesi->id }}" x-ref="layar" class="overflow-hidden rounded-lg"></div>
                    <button type="button" @click="berhenti()" class="text-sm text-slate-500 underline">Batal memindai</button>
                </div>
                <p x-show="galat" x-cloak x-text="galat" class="text-sm text-red-600"></p>
            @endif
        </form>
    @endif
</li>
