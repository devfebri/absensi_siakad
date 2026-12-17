<?php

namespace App\Services;

use App\Exceptions\AturanDilanggar;
use App\Models\Hadir\IzinGuru;
use App\Models\Hadir\Log;
use App\Models\Hadir\Sesi;
use App\Models\User;
use App\Support\Lampiran;
use Illuminate\Support\Facades\DB;

class KelolaIzinGuru
{
    public function ajukan(int $guruId, User $pengaju, array $data): IzinGuru
    {
        $data['lampiran'] = Lampiran::simpan($data['lampiran'] ?? null, 'guru');

        return IzinGuru::query()->create($data + ['guru_id' => $guruId, 'diajukan_oleh' => $pengaju->id, 'status' => 'diajukan']);
    }

    public function putuskan(IzinGuru $izin, User $pemutus, bool $setuju, ?string $catatan = null): void
    {
        DB::transaction(function () use ($izin, $pemutus, $setuju, $catatan) {
            $izin = IzinGuru::query()->lockForUpdate()->findOrFail($izin->id);
            if ($izin->status !== 'diajukan') {
                throw new AturanDilanggar('Pengajuan ini sudah diputuskan.');
            }

            $izin->update(['status' => $setuju ? 'disetujui' : 'ditolak', 'diputuskan_oleh' => $pemutus->id, 'diputuskan_pada' => now(), 'catatan_keputusan' => $catatan]);
            Log::catat($setuju ? 'izin_guru.setujui' : 'izin_guru.tolak', $izin, $pemutus->id, ['status' => 'diajukan'], ['status' => $izin->status], $catatan);

            if ($setuju) {
                // sesi yang sudah ada (termasuk yang terlanjur kosong) mengikuti izin; yang sudah dimulai tidak berubah
                $sesi = Sesi::query()->where('guru_terjadwal_id', $izin->guru_id)->whereIn('status', ['terjadwal', 'kosong'])
                    ->whereDate('tanggal', '>=', $izin->mulai->toDateString())->whereDate('tanggal', '<=', $izin->selesai->toDateString())
                    ->get()->filter(fn (Sesi $s) => $izin->mengenai($s));

                Sesi::query()->whereKey($sesi->modelKeys())->update(['status' => 'guru_izin']);
            }
        });
    }
}
