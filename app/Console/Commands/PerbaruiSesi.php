<?php

namespace App\Console\Commands;

use App\Models\Siakad\Sekolah;
use App\Services\PembuatSesi;
use App\Support\AksesSekolah;
use App\Support\SekolahSaatIni;
use Illuminate\Console\Command;

/** Dijalankan scheduler: membuat sesi hari ini dan menandai yang tidak dimulai. Aman dijalankan berulang. */
class PerbaruiSesi extends Command
{
    protected $signature = 'hadir:perbarui-sesi {--kemarin : proses juga tanggal kemarin}';

    protected $description = 'Buat sesi dari jadwal dan tandai sesi kosong atau guru izin';

    public function handle(PembuatSesi $pembuat): int
    {
        foreach (Sekolah::query()->where('status', 'aktif')->get() as $sekolah) {
            $akses = AksesSekolah::untuk($sekolah);
            if (! $akses['modul_tersedia'] || $akses['baca_saja']) {
                continue;
            }

            try {
                SekolahSaatIni::jalankanUntuk($sekolah, function () use ($pembuat) {
                    if ($this->option('kemarin')) {
                        $pembuat->untukTanggal(today()->subDay());
                    }
                    $pembuat->untukTanggal(today());
                });
            } catch (\Throwable $e) {
                report($e); // satu sekolah bermasalah tidak menghentikan yang lain
            }
        }

        return self::SUCCESS;
    }
}
