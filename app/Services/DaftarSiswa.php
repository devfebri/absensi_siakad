<?php

namespace App\Services;

use App\Models\Hadir\IzinSiswa;
use App\Models\Hadir\Pengaturan;
use App\Models\Hadir\PresensiSiswa;
use App\Models\Hadir\Sesi;
use App\Models\Siakad\RombelSiswa;
use App\Models\Siakad\Siswa;
use Illuminate\Database\Eloquent\Collection;

/** Siswa pada satu sesi, izin yang berlaku untuk mereka, dan apakah pakaian diperiksa. */
class DaftarSiswa
{
    /** Anggota rombel yang aktif, ditambah siswa yang sudah punya catatan di sesi ini (mis. sesudahnya pindah). */
    public function untuk(Sesi $sesi): Collection
    {
        return Siswa::query()
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->aktif()->whereIn('id', RombelSiswa::query()->where('rombel_id', $sesi->rombel_id)->select('siswa_id')))
                ->orWhereIn('id', PresensiSiswa::query()->where('sesi_id', $sesi->id)->select('siswa_id')))
            ->orderBy('nama_siswa')->orderBy('id')
            ->get();
    }

    /**
     * Isi otomatis Izin/Sakit untuk siswa yang izinnya sudah disetujui dan belum punya catatan.
     * Tidak menimpa isian guru dan tidak dihitung sebagai "sudah dicek guru".
     */
    public function isiIzin(Sesi $sesi, int $userId): void
    {
        if ($sesi->status !== 'dimulai' || $sesi->terkunci()) {
            return;
        }

        $baris = $this->izin($sesi, 'disetujui')
            ->whereIn('siswa_id', $this->untuk($sesi)->modelKeys())
            ->whereNotIn('siswa_id', PresensiSiswa::query()->where('sesi_id', $sesi->id)->select('siswa_id'))
            ->get()->unique('siswa_id')
            ->map(fn (IzinSiswa $i) => [
                'sekolah_id' => $sesi->sekolah_id, 'sesi_id' => $sesi->id, 'siswa_id' => $i->siswa_id, 'status' => $i->jenis,
                'izin_id' => $i->id, 'dicatat_oleh' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ])->values()->all();

        if ($baris) {
            PresensiSiswa::query()->insertOrIgnore($baris);
        }
    }

    /** Pengajuan izin berstatus tertentu yang mencakup tanggal sesi. */
    public function izin(Sesi $sesi, string $status)
    {
        $tanggal = $sesi->tanggal->toDateString();

        return IzinSiswa::query()->where('status', $status)->whereDate('mulai', '<=', $tanggal)->whereDate('selesai', '>=', $tanggal);
    }

    /** Mode "jam pertama": sesi paling awal rombel hari itu yang benar-benar bisa berlangsung. */
    public function periksaPakaian(Sesi $sesi, Pengaturan $pengaturan): bool
    {
        if (! $pengaturan->pakaian_aktif) {
            return false;
        }
        if ($pengaturan->pakaian_di === 'setiap_sesi') {
            return true;
        }

        return Sesi::query()->where('rombel_id', $sesi->rombel_id)->whereDate('tanggal', $sesi->tanggal->toDateString())
            ->whereNotIn('status', ['kosong', 'guru_izin', 'libur'])
            ->orderBy('jam_mulai')->orderBy('id')->value('id') === $sesi->id;
    }
}
