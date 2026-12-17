<?php

namespace App\Services;

use App\Exceptions\AturanDilanggar;
use App\Jobs\SinkronAbsensi;
use App\Models\Hadir\IzinSiswa;
use App\Models\Hadir\Log;
use App\Models\Hadir\PresensiSiswa;
use App\Models\Hadir\Sesi;
use App\Models\Siakad\Rombel;
use App\Models\Siakad\RombelSiswa;
use App\Models\Siakad\Siswa;
use App\Models\User;
use App\Support\Lampiran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class KelolaIzinSiswa
{
    public function __construct(private readonly DaftarSiswa $daftar) {}

    /** Pemanggil wajib memastikan $siswaId adalah diri sendiri atau anaknya. */
    public function ajukan(int $siswaId, User $pengaju, array $data, ?UploadedFile $lampiran): IzinSiswa
    {
        return DB::transaction(function () use ($siswaId, $pengaju, $data, $lampiran) {
            $bentrok = IzinSiswa::query()->where('siswa_id', $siswaId)->where('status', '!=', 'ditolak')
                ->whereDate('mulai', '<=', $data['selesai'])->whereDate('selesai', '>=', $data['mulai'])
                ->lockForUpdate()->exists();

            if ($bentrok) {
                throw new AturanDilanggar('Sudah ada pengajuan izin pada tanggal tersebut.');
            }

            return IzinSiswa::query()->create([
                'siswa_id' => $siswaId, 'diajukan_oleh' => $pengaju->id, 'status' => 'diajukan',
                'jenis' => $data['jenis'], 'mulai' => $data['mulai'], 'selesai' => $data['selesai'], 'keterangan' => $data['keterangan'],
                'lampiran' => Lampiran::simpan($lampiran, 'siswa'),
            ]);
        });
    }

    /** Pengajuan yang menjadi urusan pengguna ini: wali kelas atas rombelnya, admin atas semuanya. */
    public function untukPemutus(User $user): Builder
    {
        $query = IzinSiswa::query();

        if ($user->punyaPeran('admin')) {
            return $query;
        }

        $rombel = Rombel::query()->where('wali_guru_id', $user->guru?->id ?? 0)->select('id');

        return $query->whereIn('siswa_id', Siswa::query()->whereIn('kelas_id', $rombel)->select('id'));
    }

    public function putuskan(IzinSiswa $izin, User $pemutus, bool $setuju, ?string $catatan = null): void
    {
        abort_unless($this->untukPemutus($pemutus)->whereKey($izin->id)->exists(), 403, 'Hanya wali kelas siswa ini atau admin yang bisa memutuskan.');

        $terdampak = DB::transaction(function () use ($izin, $pemutus, $setuju, $catatan) {
            $izin = IzinSiswa::query()->lockForUpdate()->findOrFail($izin->id);
            if ($izin->status !== 'diajukan') {
                throw new AturanDilanggar('Pengajuan ini sudah diputuskan.');
            }

            $izin->update(['status' => $setuju ? 'disetujui' : 'ditolak', 'diputuskan_oleh' => $pemutus->id, 'diputuskan_pada' => now(), 'catatan_keputusan' => $catatan]);
            Log::catat($setuju ? 'izin_siswa.setujui' : 'izin_siswa.tolak', $izin, $pemutus->id, ['status' => 'diajukan'], ['status' => $izin->status], $catatan);

            return $setuju ? $this->terapkan($izin, $pemutus) : [];
        });

        foreach ($terdampak as $sesi) {
            SinkronAbsensi::untukSesi($sesi);
        }
    }

    /**
     * Sesi yang sudah berjalan pada rentang izin: siswa yang belum dicek diisi Izin/Sakit, dan yang
     * tercatat Alpa diganti karena suratnya diterima. Hadir/Terlambat tidak diubah; sesi terkunci dilewati.
     */
    /** @return array<int, Sesi> sesi yang rekapnya perlu diperbarui */
    private function terapkan(IzinSiswa $izin, User $pemutus): array
    {
        $sesiDaftar = Sesi::query()
            ->where('status', 'dimulai')
            ->whereIn('rombel_id', RombelSiswa::query()->where('siswa_id', $izin->siswa_id)->select('rombel_id'))
            ->whereDate('tanggal', '>=', $izin->mulai->toDateString())->whereDate('tanggal', '<=', $izin->selesai->toDateString())
            ->lockForUpdate()->get();

        $terdampak = [];

        foreach ($sesiDaftar as $sesi) {
            if ($sesi->terkunci()) {
                continue;
            }
            $this->daftar->isiIzin($sesi, $pemutus->id);
            $terdampak[] = $sesi;

            $alpa = PresensiSiswa::query()->where('sesi_id', $sesi->id)->where('siswa_id', $izin->siswa_id)->where('status', 'alpa')->first();
            if ($alpa) {
                $alpa->update(['status' => $izin->jenis, 'izin_id' => $izin->id, 'diubah_pada' => now()]);
                Log::catat('presensi.izin', $alpa, $pemutus->id, ['siswa_id' => $izin->siswa_id, 'status' => 'alpa'], ['siswa_id' => $izin->siswa_id, 'status' => $izin->jenis], 'Izin disetujui');
            }
        }

        return $terdampak;
    }
}
