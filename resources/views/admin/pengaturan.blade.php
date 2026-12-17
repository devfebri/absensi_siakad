@extends('layouts.app')
@section('judul', 'Pengaturan')

@php
    $input = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';
    // isian yang gagal disimpan dipertahankan
    $nilai = fn (string $k) => old('_token') ? old($k) : $pengaturan->{$k};
@endphp

@section('isi')
    <form method="POST" action="{{ route('admin.pengaturan.simpan') }}" class="space-y-4">
        @csrf

        <x-kartu judul="Mulai Kelas" ikon="kalender">
            <label class="block text-sm">Jendela Mulai Kelas (menit sebelum dan sesudah jam pelajaran)
                <input type="number" name="jendela_menit" min="1" max="120" required value="{{ $nilai('jendela_menit') }}" class="mt-1 block w-28 {{ $input }}">
            </label>
            <label class="mt-4 flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="qr_aktif" value="1" @checked($nilai('qr_aktif'))> Wajib scan QR Ruang</label>
            <p class="text-xs text-slate-500">Cetak dan tempel QR di tiap kelas <a href="{{ route('admin.qr') }}" class="text-brand underline">lebih dulu</a>. Pemindai kamera butuh HTTPS.</p>

            <label class="mt-4 flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="jaringan_aktif" value="1" @checked($nilai('jaringan_aktif'))> Hanya dari jaringan sekolah</label>
            <label class="mt-1 block text-sm">Alamat IP publik sekolah (satu per baris, boleh rentang seperti 36.80.1.0/24)
                <textarea name="ip_sekolah" rows="3" class="mt-1 block w-full {{ $input }}">{{ old('_token') ? old('ip_sekolah') : implode("\n", $pengaturan->ip_sekolah ?? []) }}</textarea>
            </label>
            <p class="text-xs text-slate-500">Alamat IP Anda saat ini: <strong>{{ $ipSaya }}</strong></p>
        </x-kartu>

        <x-kartu judul="Pemeriksaan Pakaian" ikon="orang">
            <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="pakaian_aktif" value="1" @checked($nilai('pakaian_aktif'))> Aktifkan pemeriksaan pakaian</label>
            <label class="mt-3 block text-sm">Diperiksa pada
                <select name="pakaian_di" class="mt-1 block {{ $input }}">
                    <option value="jam_pertama" @selected($nilai('pakaian_di') === 'jam_pertama')>Jam pertama saja</option>
                    <option value="setiap_sesi" @selected($nilai('pakaian_di') === 'setiap_sesi')>Setiap jam pelajaran</option>
                </select>
            </label>

            <div class="mt-3 space-y-2" x-data="{ item: {{ Js::from($item) }}, pindah(i, ke) { const [x] = this.item.splice(i, 1); this.item.splice(i + ke, 0, x) } }">
                <p class="text-sm">Item yang diperiksa</p>
                <template x-for="(it, i) in item" :key="it.kunci ?? it.kode">
                    <div class="flex gap-1">
                        <input type="hidden" :name="`item[${i}][kode]`" :value="it.kode">
                        <input :name="`item[${i}][nama]`" x-model="it.nama" maxlength="50" aria-label="Nama item" class="min-w-0 flex-1 {{ $input }}">
                        <button type="button" @click="pindah(i, -1)" :disabled="i === 0" aria-label="Naikkan" class="rounded-lg border border-slate-300 px-3 disabled:opacity-30">↑</button>
                        <button type="button" @click="pindah(i, 1)" :disabled="i === item.length - 1" aria-label="Turunkan" class="rounded-lg border border-slate-300 px-3 disabled:opacity-30">↓</button>
                        <button type="button" @click="item.splice(i, 1)" class="rounded-lg border border-red-300 px-3 text-sm text-red-700">Hapus</button>
                    </div>
                </template>
                <button type="button" @click="item.push({ kode: '', nama: '', kunci: Date.now() })" class="text-sm font-semibold text-brand underline">+ Tambah item</button>
            </div>
        </x-kartu>

        <x-kartu judul="Rekap" ikon="grafik">
            <label class="block text-sm">Tandai "perlu perhatian" bila alpa sebanyak
                <input type="number" name="batas_alpa" min="1" max="100" required value="{{ $nilai('batas_alpa') }}" class="mt-1 block w-28 {{ $input }}">
            </label>
        </x-kartu>

        <button class="w-full rounded-lg bg-brand px-4 py-3 font-semibold text-white">Simpan pengaturan</button>
    </form>
@endsection
