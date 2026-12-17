{{-- Satu pengajuan izin siswa. Variabel: $izin, $putuskan (bool). --}}
<div class="border-b border-slate-100 py-3 first:pt-0 last:border-0 last:pb-0">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="font-semibold">{{ $izin->siswa?->nama_siswa }} <span class="font-normal text-slate-500">· {{ $izin->siswa?->rombel?->nama_kelas }}</span></p>
            <p class="text-sm">{{ ucfirst($izin->jenis) }} · {{ $izin->mulai->translatedFormat('d M Y') }}@if (! $izin->mulai->isSameDay($izin->selesai)) – {{ $izin->selesai->translatedFormat('d M Y') }}@endif</p>
            <p class="break-words text-sm text-slate-500">{{ $izin->keterangan }}</p>
            @if ($izin->lampiran)
                <a href="{{ \App\Support\Lampiran::url('siswa', $izin) }}" target="_blank" rel="noopener" class="text-sm font-medium text-brand underline">Lihat surat</a>
            @endif
            @if ($izin->catatan_keputusan) <p class="text-sm text-slate-500">Catatan: {{ $izin->catatan_keputusan }}</p> @endif
            <p class="text-xs text-slate-400">{{ $izin->created_at->diffForHumans() }}</p>
        </div>
        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ ['diajukan' => 'bg-amber-100 text-amber-800', 'disetujui' => 'bg-emerald-100 text-emerald-800', 'ditolak' => 'bg-red-100 text-red-800'][$izin->status] }}">{{ $izin->status === 'diajukan' ? 'Menunggu' : ucfirst($izin->status) }}</span>
    </div>
    @if ($putuskan && $izin->status === 'diajukan')
        <form method="POST" action="{{ route('wali.izin.putuskan', ['izin' => $izin->id]) }}" class="mt-2 flex flex-wrap gap-2">
            @csrf
            <input name="catatan" maxlength="255" placeholder="Catatan (opsional)" class="min-w-40 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button name="keputusan" value="setuju" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Setujui</button>
            <button name="keputusan" value="tolak" class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">Tolak</button>
        </form>
    @endif
</div>
