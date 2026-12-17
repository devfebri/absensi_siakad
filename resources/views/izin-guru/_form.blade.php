<div class="grid gap-3 sm:grid-cols-2">
    <label class="text-sm">Jenis
        <select name="jenis" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
            @foreach (['sakit' => 'Sakit', 'izin' => 'Izin', 'dinas' => 'Dinas'] as $nilai => $nama)
                <option value="{{ $nilai }}" @selected(old('jenis') === $nilai)>{{ $nama }}</option>
            @endforeach
        </select>
    </label>
    <span class="hidden sm:block"></span>
    @foreach (['mulai' => ['date', 'Mulai tanggal', true], 'selesai' => ['date', 'Sampai tanggal', true], 'jam_mulai' => ['time', 'Dari jam (opsional)', false], 'jam_selesai' => ['time', 'Sampai jam (opsional)', false]] as $nama => [$tipe, $label, $wajib])
        <label class="text-sm">{{ $label }}
            <input type="{{ $tipe }}" name="{{ $nama }}" value="{{ old($nama) }}" @required($wajib) class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </label>
    @endforeach
    <label class="text-sm sm:col-span-2">Alasan
        <textarea name="alasan" required maxlength="500" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('alasan') }}</textarea>
    </label>
    <label class="text-sm sm:col-span-2">Surat (opsional, foto atau PDF, maks. 2 MB)
        <input type="file" name="lampiran" accept="image/jpeg,image/png,image/webp,application/pdf" class="mt-1 w-full text-sm">
    </label>
</div>
@if ($errors->any())
    <ul class="text-sm text-red-600">
        @foreach ($errors->all() as $galat) <li>{{ $galat }}</li> @endforeach
    </ul>
@endif
