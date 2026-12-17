<?php

namespace App\Services;

use App\Exceptions\AturanDilanggar;
use App\Models\Hadir\Log;
use App\Models\Hadir\Pengaturan as Model;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Support\Str;

/** Menyimpan pengaturan presensi satu sekolah. */
class SimpanPengaturan
{
    /** @param  array<string, mixed>  $data  isian yang sudah divalidasi */
    public function jalankan(User $admin, array $data): void
    {
        $lama = Pengaturan::ambil();
        $ip = $this->daftarIp($data['ip_sekolah'] ?? '');
        $item = $this->daftarItem($lama, $data['item'] ?? [], $data['item_baru'] ?? []);

        if (! empty($data['jaringan_aktif']) && ! $ip) {
            throw new AturanDilanggar('Isi minimal satu alamat IP sekolah sebelum mengaktifkan pembatasan jaringan.');
        }
        if (! empty($data['pakaian_aktif']) && ! collect($item)->contains('aktif', true)) {
            throw new AturanDilanggar('Isi minimal satu item pakaian sebelum mengaktifkan pemeriksaan pakaian.');
        }

        $sebelum = $lama->exists ? $lama->only(['jendela_menit', 'batas_alpa', 'pakaian_aktif', 'pakaian_di', 'item_pakaian', 'qr_aktif', 'jaringan_aktif', 'ip_sekolah']) : null;
        $baru = [
            'jendela_menit' => (int) $data['jendela_menit'],
            'batas_alpa' => (int) $data['batas_alpa'],
            'pakaian_aktif' => ! empty($data['pakaian_aktif']),
            'pakaian_di' => $data['pakaian_di'],
            'item_pakaian' => $item,
            'qr_aktif' => ! empty($data['qr_aktif']),
            'jaringan_aktif' => ! empty($data['jaringan_aktif']),
            'ip_sekolah' => $ip,
        ];
        $model = Model::query()->updateOrCreate([], $baru);

        Log::catat('pengaturan.ubah', $model, $admin->id, $sebelum, $baru);
    }

    /** @return array<int, string> alamat IP atau rentang CIDR, satu per baris */
    private function daftarIp(string $teks): array
    {
        return collect(preg_split('/[\s,;]+/', $teks, -1, PREG_SPLIT_NO_EMPTY))->each(function (string $baris) {
            [$alamat, $awalan] = array_pad(explode('/', $baris, 2), 2, null);
            $sah = filter_var($alamat, FILTER_VALIDATE_IP) !== false;
            $maks = str_contains($alamat, ':') ? 128 : 32;
            // awalan /0 berarti semua alamat: pembatasan jadi tidak berarti
            if (! $sah || ($awalan !== null && (! ctype_digit($awalan) || $awalan < 1 || $awalan > $maks))) {
                throw new AturanDilanggar("Alamat IP tidak sah: {$baris}");
            }
        })->unique()->values()->all();
    }

    /**
     * Item yang dihapus admin tidak dibuang, hanya dinonaktifkan, agar catatan lama tetap terbaca.
     *
     * @return array<int, array{kode: string, nama: string, urutan: int, aktif: bool}>
     */
    private function daftarItem(Model $lama, array $dikirim, array $tambahan): array
    {
        $dikenal = Pengaturan::namaItem($lama);
        $hasil = [];

        foreach ([...array_values($dikirim), ...array_map(fn ($nama) => ['kode' => null, 'nama' => $nama], array_values($tambahan))] as $baris) {
            $nama = trim((string) ($baris['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }
            $kode = (string) ($baris['kode'] ?? '');
            if (! isset($dikenal[$kode])) {
                // nama yang sama dengan item lama menghidupkan item itu kembali
                $kode = array_search(mb_strtolower($nama), array_map('mb_strtolower', $dikenal), true) ?: $this->kodeBaru($nama, $dikenal);
                $dikenal[$kode] = $nama;
            }
            $hasil[$kode] = ['kode' => $kode, 'nama' => $nama, 'urutan' => count($hasil) + 1, 'aktif' => true];
        }

        foreach ($lama->item_pakaian ?? collect(Pengaturan::itemPakaian($lama))->map(fn ($nama, $kode) => compact('kode', 'nama'))->values()->all() as $baris) {
            $hasil[$baris['kode']] ??= ['kode' => $baris['kode'], 'nama' => $baris['nama'], 'urutan' => count($hasil) + 1, 'aktif' => false];
        }

        return array_values($hasil);
    }

    private function kodeBaru(string $nama, array $dikenal): string
    {
        $dasar = Str::limit(Str::slug($nama, '_') ?: 'item', 25, '');
        $kode = $dasar;
        for ($i = 2; isset($dikenal[$kode]); $i++) {
            $kode = "{$dasar}_{$i}";
        }

        return $kode;
    }
}
