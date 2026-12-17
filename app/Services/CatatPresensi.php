<?php

namespace App\Services;

use App\Exceptions\AturanDilanggar;
use App\Jobs\SinkronAbsensi;
use App\Models\Hadir\Log;
use App\Models\Hadir\Pakaian;
use App\Models\Hadir\PresensiSiswa;
use App\Models\Hadir\Sesi;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya jalur penulisan presensi dan pakaian. Setiap tindakan idempoten: request yang sama
 * dikirim dua kali tidak membuat data ganda maupun catatan log tambahan.
 */
class CatatPresensi
{
    public const STATUS = ['hadir' => 'H', 'terlambat' => 'T', 'izin' => 'I', 'sakit' => 'S', 'alpa' => 'A'];

    /** Status yang pakaiannya diperiksa. */
    public const STATUS_DI_KELAS = ['hadir', 'terlambat'];

    public function __construct(private readonly DaftarSiswa $daftar) {}

    public function tandai(Sesi $sesi, User $user, int $siswaId, string $status): void
    {
        $this->dalamSesi($sesi, $user, function (Sesi $sesi) use ($user, $siswaId, $status) {
            $this->pastikanAnggota($sesi, $siswaId);
            $baris = PresensiSiswa::query()->where('sesi_id', $sesi->id)->where('siswa_id', $siswaId)->first();

            if ($baris?->status === $status) {
                $this->tandaiDiisi($sesi); // guru menegaskan isian otomatis

                return;
            }

            if ($baris) {
                $sebelum = $baris->status;
                $baris->update(['status' => $status, 'dicatat_oleh' => $user->id, 'diubah_pada' => now()]);
                Log::catat('presensi.ubah', $baris, $user->id, ['siswa_id' => $siswaId, 'status' => $sebelum], ['siswa_id' => $siswaId, 'status' => $status]);
            } else {
                $baris = PresensiSiswa::query()->create(['sesi_id' => $sesi->id, 'siswa_id' => $siswaId, 'status' => $status, 'dicatat_oleh' => $user->id]);
                // penandaan pertama tidak dicatat, kecuali koreksi admin atas kelas guru lain
                if ($this->koreksi($sesi, $user)) {
                    Log::catat('presensi.koreksi', $baris, $user->id, null, ['siswa_id' => $siswaId, 'status' => $status]);
                }
            }

            if (! in_array($status, self::STATUS_DI_KELAS, true)) {
                Pakaian::query()->where('sesi_id', $sesi->id)->where('siswa_id', $siswaId)->delete();
            }
            $this->tandaiDiisi($sesi);
        });
    }

    /** Tandai Hadir semua siswa yang masih belum dicek. @return array<int, int> id siswa yang ditandai */
    public function semuaHadir(Sesi $sesi, User $user): array
    {
        return $this->dalamSesi($sesi, $user, function (Sesi $sesi) use ($user) {
            $sudah = PresensiSiswa::query()->where('sesi_id', $sesi->id)->pluck('siswa_id');
            $belum = $this->daftar->untuk($sesi)->pluck('id')->diff($sudah)->values();

            if ($belum->isNotEmpty()) {
                PresensiSiswa::query()->insertOrIgnore($belum->map(fn (int $id) => [
                    'sekolah_id' => $sesi->sekolah_id, 'sesi_id' => $sesi->id, 'siswa_id' => $id, 'status' => 'hadir',
                    'dicatat_oleh' => $user->id, 'created_at' => now(), 'updated_at' => now(),
                ])->all());
                if ($this->koreksi($sesi, $user)) {
                    Log::catat('presensi.koreksi', $sesi, $user->id, null, ['semua_hadir' => $belum->all()]);
                }
            }
            $this->tandaiDiisi($sesi);

            return $belum->all();
        });
    }

    public function pakaian(Sesi $sesi, User $user, int $siswaId, string $item, bool $tidakLengkap): void
    {
        $this->dalamSesi($sesi, $user, function (Sesi $sesi) use ($user, $siswaId, $item, $tidakLengkap) {
            $pengaturan = Pengaturan::ambil();
            if (! $this->daftar->periksaPakaian($sesi, $pengaturan)) {
                throw new AturanDilanggar('Kelengkapan pakaian tidak diperiksa pada sesi ini.');
            }
            if (! array_key_exists($item, Pengaturan::itemPakaian($pengaturan))) {
                throw new AturanDilanggar('Item pakaian tidak dikenal.');
            }
            $this->pastikanAnggota($sesi, $siswaId);
            $status = PresensiSiswa::query()->where('sesi_id', $sesi->id)->where('siswa_id', $siswaId)->value('status');
            if (! in_array($status, self::STATUS_DI_KELAS, true)) {
                throw new AturanDilanggar('Pakaian hanya dicatat untuk siswa yang hadir atau terlambat.');
            }

            $kunci = ['sesi_id' => $sesi->id, 'siswa_id' => $siswaId, 'item' => $item];
            if ($tidakLengkap) {
                $baris = Pakaian::query()->firstOrCreate($kunci);
                if ($baris->wasRecentlyCreated && $this->koreksi($sesi, $user)) {
                    Log::catat('pakaian.koreksi', $baris, $user->id, null, ['siswa_id' => $siswaId, 'item' => $item]);
                }
            } elseif ($baris = Pakaian::query()->where($kunci)->first()) {
                Log::catat('pakaian.hapus', $baris, $user->id, ['siswa_id' => $siswaId, 'item' => $item], null);
                $baris->delete();
            }
        });
    }

    /** Guru pengajar sesi, atau admin. Kunci tidak diperiksa di sini. */
    public function berhak(Sesi $sesi, User $user): bool
    {
        return $user->punyaPeran('admin') || $this->pengajar($sesi, $user);
    }

    public function bolehUbah(Sesi $sesi, User $user): bool
    {
        return $sesi->status === 'dimulai' && $this->berhak($sesi, $user) && ($user->punyaPeran('admin') || ! $sesi->terkunci());
    }

    private function koreksi(Sesi $sesi, User $user): bool
    {
        return ! $this->pengajar($sesi, $user) || $sesi->terkunci();
    }

    private function pengajar(Sesi $sesi, User $user): bool
    {
        return $user->punyaPeran('guru', 'wali_kelas') && $sesi->guru_pengajar_id !== null && $sesi->guru_pengajar_id === $user->guru?->id;
    }

    private function dalamSesi(Sesi $sesi, User $user, callable $aksi): mixed
    {
        $hasil = DB::transaction(function () use ($sesi, $user, $aksi) {
            // baris sesi dikunci agar penulisan bersamaan pada kelas yang sama berurutan
            $sesi = Sesi::query()->lockForUpdate()->findOrFail($sesi->id);

            if ($sesi->status !== 'dimulai') {
                throw new AturanDilanggar('Kelas belum dimulai.');
            }
            if (! $this->berhak($sesi, $user)) {
                throw new AturanDilanggar('Hanya guru yang mengajar atau admin yang bisa mengubah presensi ini.');
            }
            if (! $user->punyaPeran('admin') && $sesi->terkunci()) {
                throw new AturanDilanggar('Presensi sudah dikunci admin.');
            }

            return $aksi($sesi);
        }, 3);

        SinkronAbsensi::untukSesi($sesi);

        return $hasil;
    }

    private function pastikanAnggota(Sesi $sesi, int $siswaId): void
    {
        if (! $this->daftar->untuk($sesi)->contains('id', $siswaId)) {
            throw new AturanDilanggar('Siswa ini bukan anggota rombel pada sesi tersebut.');
        }
    }

    private function tandaiDiisi(Sesi $sesi): void
    {
        $sesi->presensi_pertama_pada ??= now();
        $sesi->presensi_terakhir_pada = now();
        $sesi->save();
    }
}
