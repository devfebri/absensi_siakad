<?php

namespace App\Jobs;

use App\Models\Hadir\Sesi;
use App\Models\Siakad\Sekolah;
use App\Services\SinkronAbsensiHarian;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

/**
 * Rekap harian yang di-debounce: banyak ketukan dalam waktu singkat menjadi satu sinkron per
 * (sekolah, tanggal, rombel). Kunci unik dilepas saat mulai diproses, agar ketukan sesudahnya dijadwalkan lagi.
 */
class SinkronAbsensi implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    private const TUNDA_DETIK = 90;

    public int $uniqueFor = 600;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public readonly int $sekolahId, public readonly string $tanggal, public readonly int $rombelId) {}

    public static function untukSesi(Sesi $sesi): void
    {
        self::dispatch($sesi->sekolah_id, $sesi->tanggal->toDateString(), $sesi->rombel_id)->delay(now()->addSeconds(self::TUNDA_DETIK));
    }

    public function uniqueId(): string
    {
        return "{$this->sekolahId}:{$this->tanggal}:{$this->rombelId}";
    }

    public function handle(SinkronAbsensiHarian $sinkron): void
    {
        if ($sekolah = Sekolah::query()->find($this->sekolahId)) {
            $sinkron->untuk($sekolah, Carbon::parse($this->tanggal), $this->rombelId);
        }
    }
}
