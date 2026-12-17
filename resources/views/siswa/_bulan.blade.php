<form method="GET" class="flex items-end gap-2">
    <label class="text-sm">Bulan
        <input type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" class="block rounded-lg border border-slate-300 bg-white px-3 py-2">
    </label>
    <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
</form>
