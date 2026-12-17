<?php

namespace App\Services;

use App\Models\Siakad\Jadwal;
use App\Models\Siakad\Semester;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Satu-satunya tempat Ruang Hadir membaca jadwal SIAKAD: semester aktif yang mencakup tanggal itu,
 * hari yang cocok, dan hanya baris yang berlaku pada tanggal itu.
 */
class JadwalHariIni
{
    private static ?bool $punyaMasaBerlaku = null;

    /** @return Collection<int, Jadwal> */
    public function untuk(Carbon $tanggal): Collection
    {
        $hari = $tanggal->toDateString();
        $semester = Semester::query()->where('aktif', true)->whereDate('mulai', '<=', $hari)->whereDate('selesai', '>=', $hari)->first();

        if (! $semester) {
            return collect();
        }

        self::$punyaMasaBerlaku ??= Schema::hasColumn('jadwal', 'berlaku_mulai');

        return Jadwal::query()
            ->where('semester_id', $semester->id)
            ->where('hari', $tanggal->dayOfWeekIso)
            ->when(self::$punyaMasaBerlaku, fn ($q) => $q
                ->where(fn ($w) => $w->whereNull('berlaku_mulai')->orWhereDate('berlaku_mulai', '<=', $hari))
                ->where(fn ($w) => $w->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', $hari)))
            ->get();
    }
}
