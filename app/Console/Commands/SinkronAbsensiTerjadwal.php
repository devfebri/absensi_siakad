<?php

namespace App\Console\Commands;

use App\Models\Hadir\Sesi;
use App\Models\Siakad\Sekolah;
use App\Services\SinkronAbsensiHarian;
use App\Support\AksesSekolah;
use App\Support\SekolahSaatIni;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/** Jaring pengaman dan penulis alpa setelah jam terakhir. Aman dijalankan berulang. */
class SinkronAbsensiTerjadwal extends Command
{
    protected $signature = 'hadir:sinkron-absensi {--kemarin : proses tanggal kemarin, bukan hari ini}';

    protected $description = 'Tulis rekap harian presensi ke tabel absensi SIAKAD';

    public function handle(SinkronAbsensiHarian $sinkron): int
    {
        $tanggal = $this->option('kemarin') ? today()->subDay() : today();

        foreach (Sekolah::query()->where('status', 'aktif')->get() as $sekolah) {
            $akses = AksesSekolah::untuk($sekolah);
            if (! $akses['modul_tersedia'] || $akses['baca_saja']) {
                continue;
            }

            foreach ($this->rombel($sekolah, $tanggal) as $rombelId) {
                try {
                    $sinkron->untuk($sekolah, $tanggal, $rombelId);
                } catch (\Throwable $e) {
                    report($e); // satu rombel bermasalah tidak menghentikan yang lain
                }
            }
        }

        return self::SUCCESS;
    }

    private function rombel(Sekolah $sekolah, Carbon $tanggal): array
    {
        return SekolahSaatIni::jalankanUntuk($sekolah, fn () => Sesi::query()
            ->whereDate('tanggal', $tanggal->toDateString())->whereHas('presensi')
            ->distinct()->pluck('rombel_id')->all());
    }
}
