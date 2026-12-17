<p class="text-sm text-slate-500">{{ now()->translatedFormat('l, d F Y') }} · diperbarui {{ now()->format('H:i:s') }}</p>

<dl class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
    @foreach ($ringkasan as $label => $nilai)
        <div class="rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
            <dt class="text-xs text-slate-500">{{ $label }}</dt>
            <dd class="text-2xl font-semibold">{{ $nilai }}</dd>
        </div>
    @endforeach
</dl>

@if ($sesi->isEmpty())
    <x-kosong ikon="kalender" pesan="Tidak ada jadwal hari ini."/>
@else
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-left">
                    <th class="sticky left-0 bg-white px-3 py-2">Jam</th>
                    @foreach ($rombel as $r) <th class="min-w-40 px-2 py-2">{{ $r->nama_kelas }}</th> @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($baris->sortKeys() as $jam => $isi)
                    <tr class="border-b border-slate-100 align-top last:border-0">
                        <th class="sticky left-0 bg-white px-3 py-2 text-left font-medium whitespace-nowrap">
                            {{ $jam }}
                            @if ($isi->first()->jam_ke_mulai)
                                <span class="block text-xs font-normal text-slate-400">JP {{ $isi->first()->jam_ke_mulai }}@if ($isi->first()->jam_ke_selesai > $isi->first()->jam_ke_mulai)–{{ $isi->first()->jam_ke_selesai }}@endif</span>
                            @endif
                        </th>
                        @foreach ($rombel as $r)
                            <td class="px-2 py-2">
                                @foreach ($isi->where('rombel_id', $r->id) as $s)
                                    @php $kuning = isset($tanda[$s->id]); @endphp
                                    <a href="{{ route('pantauan.sesi', ['sesi' => $s->id]) }}" class="mb-1 block rounded-lg p-2 ring-1 {{ $kuning ? 'bg-yellow-100 ring-yellow-400' : 'ring-slate-200 hover:bg-slate-50' }}">
                                        <span class="block font-medium">{{ ($s->guruPengajar ?? $s->guruPengganti ?? $s->guruTerjadwal)?->nama_guru ?? 'Belum ada guru' }}</span>
                                        <span class="block text-xs text-slate-500">{{ $s->mapel?->mapel_nama }}</span>
                                        <x-lencana :sesi="$s"/>
                                        @if ($s->guruPengajar && $s->guru_pengajar_id !== $s->guru_terjadwal_id)
                                            <span class="block text-xs text-slate-500">menggantikan {{ $s->guruTerjadwal?->nama_guru }}</span>
                                        @endif
                                        @if ($kuning) <span class="block text-xs font-semibold text-yellow-900">{{ $tanda[$s->id] }}</span> @endif
                                        @if ($s->status === 'dimulai')
                                            <span class="block text-xs">Hadir <strong>{{ (int) ($presensi[$s->id]->hadir ?? 0) }}/{{ $anggota[$s->rombel_id] ?? 0 }}</strong></span>
                                        @endif
                                    </a>
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
