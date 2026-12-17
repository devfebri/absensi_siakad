<?php

namespace App\Services;

use App\Models\Hadir\PresensiSiswa;
use App\Models\Hadir\Sesi;
use App\Models\Siakad\RombelSiswa;
use App\Models\Siakad\Siswa;
use Illuminate\Support\Collection;

/** Tanda "Presensi belum diisi" dan "Belum lengkap" untuk banyak sesi sekaligus (jumlah query tetap). */
class TandaPresensi
{
    /** @param Collection<int, Sesi> $sesi @return array<int, string> teks tanda per id sesi */
    public function untuk(Collection $sesi): array
    {
        $selesai = $sesi->filter(fn (Sesi $s) => $s->status === 'dimulai' && now()->gt($s->waktuSelesai()));
        if ($selesai->isEmpty()) {
            return [];
        }

        $anggota = RombelSiswa::query()
            ->whereIn('rombel_id', $selesai->pluck('rombel_id'))
            ->whereIn('siswa_id', Siswa::query()->aktif()->select('id'))
            ->selectRaw('rombel_id, count(*) as jumlah')->groupBy('rombel_id')->pluck('jumlah', 'rombel_id');
        $tercatat = PresensiSiswa::query()->whereIn('sesi_id', $selesai->pluck('id'))
            ->selectRaw('sesi_id, count(*) as jumlah')->groupBy('sesi_id')->pluck('jumlah', 'sesi_id');

        $tanda = [];
        foreach ($selesai as $s) {
            $belum = (int) ($anggota[$s->rombel_id] ?? 0) - (int) ($tercatat[$s->id] ?? 0);
            if ($s->presensi_pertama_pada === null) {
                $tanda[$s->id] = 'Presensi belum diisi';
            } elseif ($belum > 0) {
                $tanda[$s->id] = "Belum lengkap: {$belum} siswa";
            }
        }

        return $tanda;
    }
}
