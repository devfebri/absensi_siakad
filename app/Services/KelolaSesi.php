<?php

namespace App\Services;

use App\Exceptions\AturanDilanggar;
use App\Models\Hadir\Log;
use App\Models\Hadir\Sesi;
use App\Models\Siakad\Guru;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Tindakan admin atas sesi: membukakan kelas, menunjuk pengganti, menandai libur. */
class KelolaSesi
{
    public function __construct(private readonly DaftarSiswa $daftar) {}

    public function bukakan(Sesi $sesi, User $admin, string $alasan, ?int $guruId = null): void
    {
        $alasan = $this->wajibAlasan($alasan);

        $this->ubah($sesi, function (Sesi $sesi) use ($admin, $alasan, $guruId) {
            if ($sesi->status === 'dimulai') {
                throw new AturanDilanggar('Kelas ini sudah dimulai.');
            }
            if ($sesi->waktuMulai()->isFuture()) {
                throw new AturanDilanggar('Jam pelajaran ini belum tiba.');
            }
            $pengajar = $guruId ? $this->guru($guruId)->id : $sesi->penanggungJawabId();
            if (! $pengajar) {
                throw new AturanDilanggar('Jadwal ini belum punya guru. Pilih guru pengajar.');
            }

            $sebelum = ['status' => $sesi->status];
            $sesi->fill(['status' => 'dimulai', 'guru_pengajar_id' => $pengajar, 'dimulai_pada' => now(), 'terlambat_menit' => null, 'cara_mulai' => 'admin', 'dibuka_admin_oleh' => $admin->id, 'alasan_admin' => $alasan])->save();
            Log::catat('sesi.bukakan', $sesi, $admin->id, $sebelum, ['status' => 'dimulai', 'guru_pengajar_id' => $pengajar], $alasan);
            $this->daftar->isiIzin($sesi, $admin->id);
        });
    }

    public function tunjukPengganti(Sesi $sesi, User $admin, ?int $guruId): void
    {
        $this->ubah($sesi, function (Sesi $sesi) use ($admin, $guruId) {
            if ($sesi->status === 'dimulai') {
                throw new AturanDilanggar('Kelas ini sudah dimulai.');
            }
            $baru = $guruId ? $this->guru($guruId)->id : null;
            $sebelum = ['guru_pengganti_id' => $sesi->guru_pengganti_id];
            $sesi->update(['guru_pengganti_id' => $baru]);
            Log::catat('sesi.tunjuk_pengganti', $sesi, $admin->id, $sebelum, ['guru_pengganti_id' => $baru]);
        });
    }

    public function liburkan(Sesi $sesi, User $admin, string $alasan): void
    {
        $alasan = $this->wajibAlasan($alasan);

        $this->ubah($sesi, function (Sesi $sesi) use ($admin, $alasan) {
            if ($sesi->status === 'dimulai') {
                throw new AturanDilanggar('Kelas yang sudah dimulai tidak bisa diliburkan.');
            }
            $sebelum = ['status' => $sesi->status];
            $sesi->update(['status' => 'libur']);
            Log::catat('sesi.libur', $sesi, $admin->id, $sebelum, ['status' => 'libur'], $alasan);
        });
    }

    private function ubah(Sesi $sesi, callable $aksi): void
    {
        DB::transaction(fn () => $aksi(Sesi::query()->lockForUpdate()->findOrFail($sesi->id)));
    }

    private function guru(int $id): Guru
    {
        return Guru::query()->find($id) ?? throw new AturanDilanggar('Guru tidak ditemukan di sekolah ini.');
    }

    private function wajibAlasan(string $alasan): string
    {
        return trim($alasan) ?: throw new AturanDilanggar('Alasan wajib diisi.');
    }
}
