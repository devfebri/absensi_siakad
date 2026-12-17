<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Hadir\PresensiSiswa;
use App\Models\Hadir\Sesi;
use App\Models\Siakad\Sekolah;
use App\Support\SekolahSaatIni;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya penulis tabel `absensi` milik SIAKAD (rekap harian untuk rapor, portal orang tua, dan WA).
 * Idempoten, tidak pernah menimpa baris `sumber = manual`, dan tidak menyentuh `notifikasi_wa_at`.
 */
class SinkronAbsensiHarian
{
    public function untuk(Sekolah $sekolah, Carbon $tanggal, int $rombelId, ?int $siswaId = null): void
    {
        SekolahSaatIni::jalankanUntuk($sekolah, fn () => DB::transaction(function () use ($sekolah, $tanggal, $rombelId, $siswaId) {
            $hari = $tanggal->toDateString();
            $sesi = Sesi::query()->whereDate('tanggal', $hari)->get(['id', 'rombel_id', 'tanggal', 'jam_selesai', 'semester_id', 'status']);
            $sesiRombel = $sesi->where('rombel_id', $rombelId);

            if ($sesiRombel->isEmpty()) {
                return;
            }

            $siswa = PresensiSiswa::query()->whereIn('sesi_id', $sesiRombel->pluck('id'))
                ->when($siswaId, fn ($q) => $q->where('siswa_id', $siswaId))
                ->distinct()->pluck('siswa_id');

            // status siswa dari semua sesi hari itu (siswa yang pindah rombel di tengah hari tetap satu rekap)
            $presensi = PresensiSiswa::query()->whereIn('sesi_id', $sesi->pluck('id'))->whereIn('siswa_id', $siswa)
                ->orderBy('sesi_id')->get()->groupBy('siswa_id');

            $hariSelesai = $this->sudahSelesai($sesiRombel);
            $semester = $sesiRombel->first()->semester_id;

            foreach ($presensi as $id => $baris) {
                [$status, $keterangan] = $this->rangkum($baris->pluck('status'));

                // alpa baru pasti setelah jam terakhir: siswa masih bisa datang, dan SIAKAD langsung mengirim WA
                if ($status === 'alpa' && ! $hariSelesai) {
                    continue;
                }

                $this->tulis($sekolah->id, (int) $id, $hari, ['kelas_id' => $rombelId, 'semester_id' => $semester, 'status' => $status, 'keterangan' => $keterangan, 'dicatat_oleh' => null]);
            }
        }, 3));
    }

    /** @param Collection<int, string> $status @return array{0: string, 1: string} */
    private function rangkum(Collection $status): array
    {
        $jumlah = $status->count();
        $hadir = $status->filter(fn (string $s) => in_array($s, CatatPresensi::STATUS_DI_KELAS, true))->count();

        if ($hadir > 0) {
            return ['hadir', "Hadir {$hadir} dari {$jumlah} jam"];
        }

        $izin = $status->first(fn (string $s) => in_array($s, ['sakit', 'izin'], true));

        return $izin ? [$izin, ucfirst($izin)." ({$jumlah} jam tercatat)"] : ['alpa', "Alpa {$jumlah} jam"];
    }

    private function sudahSelesai(Collection $sesiRombel): bool
    {
        $terakhir = $sesiRombel->where('status', '!=', 'libur')->sortByDesc('jam_selesai')->first();

        return $terakhir === null || now()->gt($terakhir->waktuSelesai());
    }

    private function tulis(int $sekolahId, int $siswaId, string $hari, array $nilai): void
    {
        $kunci = ['siswa_id' => $siswaId, 'tanggal' => $hari];

        // insert-or-ignore lalu update bersyarat: baris manual aman walau ditulis bersamaan
        Absensi::query()->insertOrIgnore($kunci + $nilai + ['sekolah_id' => $sekolahId, 'sumber' => Absensi::SUMBER_RUANG_HADIR, 'created_at' => now(), 'updated_at' => now()]);

        $baris = Absensi::query()->where('siswa_id', $siswaId)->whereDate('tanggal', $hari)->where('sumber', Absensi::SUMBER_RUANG_HADIR)->first();
        $baris?->fill($nilai)->save(); // save() tidak menulis apa pun bila tidak ada yang berubah
    }
}
