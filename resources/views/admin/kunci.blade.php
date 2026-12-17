@extends('layouts.app')
@section('judul', 'Kunci Presensi')

@section('isi')
    <x-kartu judul="Kunci Sampai Tanggal" ikon="gembok">
        <p class="mb-3 text-sm">
            @if ($sampai)
                Saat ini semua sesi sampai <strong>{{ $sampai->translatedFormat('d F Y') }}</strong> terkunci.
            @else
                Belum ada kunci tanggal. Guru masih bisa mengubah presensi kapan saja.
            @endif
        </p>

        <form method="GET" class="flex flex-wrap items-end gap-2">
            <label class="text-sm">Kunci sampai
                <input type="date" name="sampai" required max="{{ today()->toDateString() }}" value="{{ $calon?->toDateString() }}" class="block rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <button class="rounded-lg border border-brand px-4 py-2 text-sm font-semibold text-brand">Periksa</button>
        </form>

        @if ($calon)
            @php $membuka = $sampai && $calon->lt($sampai); @endphp
            <form method="POST" action="{{ route('admin.kunci.simpan') }}" class="mt-3 space-y-2 rounded-lg bg-amber-50 p-3 ring-1 ring-amber-200">
                @csrf
                <input type="hidden" name="sampai" value="{{ $calon->toDateString() }}">
                @if ($membuka)
                    <p class="text-sm text-amber-900">Kunci dimundurkan: sesi sesudah {{ $calon->translatedFormat('d F Y') }} bisa diubah guru lagi.</p>
                    <input name="alasan" required maxlength="255" placeholder="Alasan membuka kunci (wajib)" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @else
                    <p class="text-sm text-amber-900">
                        @if ($belumDiisi > 0)
                            <strong>{{ $belumDiisi }} sesi belum diisi presensinya</strong> dalam rentang ini. Setelah dikunci, guru tidak bisa mengisinya.
                        @else
                            Semua sesi dalam rentang ini sudah diisi.
                        @endif
                    </p>
                @endif
                <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white">{{ $membuka ? 'Mundurkan' : 'Kunci' }} sampai {{ $calon->translatedFormat('d M Y') }}</button>
            </form>
        @endif

        @if ($sampai)
            <form method="POST" action="{{ route('admin.kunci.simpan') }}" class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                @csrf
                <input name="alasan" required maxlength="255" placeholder="Alasan menghapus kunci (wajib)" class="min-w-40 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">Hapus kunci tanggal</button>
            </form>
        @endif
    </x-kartu>

    <x-kartu judul="Riwayat Kunci" ikon="kalender">
        @forelse ($riwayat as $log)
            <div class="border-b border-slate-100 py-2 text-sm last:border-0">
                <p class="font-medium">
                    {{ ['kunci.tanggal' => 'Kunci tanggal', 'kunci.buka_tanggal' => 'Buka kunci tanggal', 'kunci.sesi' => 'Kunci sesi', 'kunci.buka_sesi' => 'Buka kunci sesi'][$log->aksi] ?? $log->aksi }}
                    @isset($log->sesudah['kunci_sampai']) sampai {{ \Illuminate\Support\Carbon::parse($log->sesudah['kunci_sampai'])->translatedFormat('d M Y') }} @endisset
                    @if ($log->sesi_id) <a class="text-brand underline" href="{{ route('admin.sesi.presensi', ['sesi' => $log->sesi_id]) }}">lihat sesi</a> @endif
                </p>
                <p class="text-slate-500">{{ $nama[$log->user_id] ?? 'Sistem' }} · {{ $log->created_at->translatedFormat('d M Y H:i') }}@if ($log->alasan) · {{ $log->alasan }}@endif</p>
            </div>
        @empty
            <x-kosong ikon="gembok" pesan="Belum pernah ada penguncian."/>
        @endforelse
    </x-kartu>
@endsection
