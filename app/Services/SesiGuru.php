<?php

namespace App\Services;

use App\Models\Hadir\Sesi;
use App\Support\Pengaturan;
use Illuminate\Support\Collection;

/** Sesi hari ini dari sudut pandang satu guru: miliknya, dan kelas lain yang sedang bisa digantikan. */
class SesiGuru
{
    public function __construct(private readonly PembuatSesi $pembuat, private readonly TandaPresensi $tanda) {}

    /** @return array{milik: Collection<int, Sesi>, bisaDigantikan: Collection<int, Sesi>, tanda: array<int, string>} */
    public function hariIni(?int $guruId): array
    {
        $semua = $this->pembuat->untukTanggal(today());
        $menit = Pengaturan::ambil()->jendela_menit;

        $milik = $semua->filter(fn (Sesi $s) => $guruId && ($s->penanggungJawabId() === $guruId || $s->guru_pengajar_id === $guruId))->values();

        return [
            'milik' => $milik,
            'tanda' => $this->tanda->untuk($milik),
            'bisaDigantikan' => $semua->whereNotIn('id', $milik->pluck('id')->all())
                ->filter(fn (Sesi $s) => in_array($s->status, ['terjadwal', 'guru_izin'], true) && $s->dalamJendela($menit))->values(),
        ];
    }
}
