<?php

namespace App\Services;

use App\Models\Hadir\PresensiSiswa;
use App\Models\Siakad\RombelSiswa;
use App\Models\Siakad\Siswa;

/** Data "Pantauan Hari Ini": tabel jam pelajaran × rombel dengan jumlah query tetap. */
class Pantauan
{
    public function __construct(private readonly PembuatSesi $pembuat, private readonly TandaPresensi $tanda) {}

    public function hariIni(): array
    {
        $sesi = $this->pembuat->untukTanggal(today());

        $anggota = RombelSiswa::query()->whereIn('rombel_id', $sesi->pluck('rombel_id'))
            ->whereIn('siswa_id', Siswa::query()->aktif()->select('id'))
            ->selectRaw('rombel_id, count(*) as jumlah')->groupBy('rombel_id')->pluck('jumlah', 'rombel_id');
        $presensi = PresensiSiswa::query()->whereIn('sesi_id', $sesi->pluck('id'))
            ->selectRaw("sesi_id, count(*) as dicek, sum(status in ('hadir','terlambat')) as hadir")->groupBy('sesi_id')->get()->keyBy('sesi_id');
        $tanda = $this->tanda->untuk($sesi);

        $dicek = (int) $presensi->sum('dicek');
        $slot = fn ($s) => substr($s->jam_mulai, 0, 5).'–'.substr($s->jam_selesai, 0, 5);

        return [
            'sesi' => $sesi,
            'rombel' => $sesi->pluck('rombel')->filter()->unique('id')->sortBy('nama_kelas', SORT_NATURAL)->values(),
            'baris' => $sesi->groupBy($slot),
            'anggota' => $anggota,
            'presensi' => $presensi,
            'tanda' => $tanda,
            'ringkasan' => [
                'Sesi hari ini' => $sesi->where('status', '!=', 'libur')->count(),
                'Sudah mulai' => $sesi->where('status', 'dimulai')->count(),
                'Kosong' => $sesi->where('status', 'kosong')->count(),
                'Terlambat' => $sesi->where('terlambat_menit', '>', 0)->count(),
                'Belum diisi' => count(array_filter($tanda, fn (string $t) => $t === 'Presensi belum diisi')),
                'Kehadiran siswa' => $dicek ? round($presensi->sum('hadir') * 100 / $dicek).'%' : '–',
            ],
        ];
    }
}
