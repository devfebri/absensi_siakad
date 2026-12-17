{{-- Saringan rentang tanggal dan tombol ekspor. Slot tambahan: $rombel/$rombelId, $mapel/$mapelId. --}}
<form method="GET" class="flex flex-wrap items-end gap-2">
    <label class="text-sm">Dari
        <input type="date" name="dari" value="{{ $dari->toDateString() }}" class="block rounded-lg border border-slate-300 bg-white px-3 py-2">
    </label>
    <label class="text-sm">Sampai
        <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="block rounded-lg border border-slate-300 bg-white px-3 py-2">
    </label>
    @isset($rombel)
        <label class="text-sm">Rombel
            <select name="rombel" class="block rounded-lg border border-slate-300 bg-white px-3 py-2">
                @unless (request()->routeIs('guru.siswa')) <option value="">Semua</option> @endunless
                @foreach ($rombel as $r) <option value="{{ $r->id }}" @selected($rombelId === $r->id)>{{ $r->nama_kelas }}</option> @endforeach
            </select>
        </label>
    @endisset
    @isset($mapel)
        <label class="text-sm">Mapel
            <select name="mapel" class="block rounded-lg border border-slate-300 bg-white px-3 py-2">
                <option value="">Semua</option>
                @foreach ($mapel as $m) <option value="{{ $m->id }}" @selected($mapelId === $m->id)>{{ $m->mapel_nama }}</option> @endforeach
            </select>
        </label>
    @endisset
    <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
    <button name="ekspor" value="xlsx" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">Excel</button>
    <button name="ekspor" value="pdf" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">PDF</button>
</form>
