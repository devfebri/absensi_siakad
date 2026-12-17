<p class="text-sm">{{ ucfirst($izin->jenis) }} · {{ $izin->mulai->translatedFormat('d M Y') }}@if (! $izin->mulai->isSameDay($izin->selesai)) – {{ $izin->selesai->translatedFormat('d M Y') }}@endif
    @if ($izin->jam_mulai) · {{ substr($izin->jam_mulai, 0, 5) }}–{{ substr($izin->jam_selesai, 0, 5) }} @endif
</p>
<p class="text-sm text-slate-500">{{ $izin->alasan }}</p>
@if ($izin->lampiran) <a href="{{ \App\Support\Lampiran::url('guru', $izin) }}" target="_blank" rel="noopener" class="text-sm font-medium text-brand underline">Lihat surat</a> @endif
@if ($izin->catatan_keputusan) <p class="text-sm text-slate-500">Catatan: {{ $izin->catatan_keputusan }}</p> @endif
