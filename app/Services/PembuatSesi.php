<?php

namespace App\Services;

use App\Models\Hadir\HariLibur;
use App\Models\Hadir\IzinGuru;
use App\Models\Hadir\Sesi;
use App\Support\Pengaturan;
use App\Support\SekolahSaatIni;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/** Membuat sesi secara lazy dari jadwal dan menjaga status sesi yang belum dimulai. Aman dipanggil berulang. */
class PembuatSesi
{
    public function __construct(private readonly JadwalHariIni $jadwal) {}

    /** @return Collection<int, Sesi> seluruh sesi sekolah ini pada tanggal tersebut */
    public function untukTanggal(Carbon $tanggal): Collection
    {
        $hari = $tanggal->toDateString();

        // Tanggal lampau tidak disusun ulang: jadwal sekarang belum tentu sama dengan jadwal saat itu.
        if ($hari >= today()->subDay()->toDateString()) {
            $this->selaraskan($tanggal);
        }

        $this->tandaiTerlewat($tanggal);

        return Sesi::query()
            ->with(['rombel', 'mapel', 'guruTerjadwal', 'guruPengganti', 'guruPengajar'])
            ->whereDate('tanggal', $hari)
            ->orderBy('jam_mulai')->orderBy('rombel_id')
            ->get();
    }

    private function selaraskan(Carbon $tanggal): void
    {
        $hari = $tanggal->toDateString();

        if (HariLibur::query()->whereDate('tanggal_mulai', '<=', $hari)->whereDate('tanggal_selesai', '>=', $hari)->exists()) {
            Sesi::query()->whereDate('tanggal', $hari)->whereIn('status', ['terjadwal', 'kosong', 'guru_izin'])->update(['status' => 'libur']);

            return;
        }

        $jadwal = $this->jadwal->untuk($tanggal)->keyBy('id');
        $ada = Sesi::query()->whereDate('tanggal', $hari)->get()->keyBy('jadwal_id');
        $salin = fn ($j) => [
            'rombel_id' => $j->kelas_id, 'mapel_id' => $j->mapel_id, 'semester_id' => $j->semester_id,
            'jam_mulai' => $j->jam_mulai, 'jam_selesai' => $j->jam_selesai,
            'jam_ke_mulai' => $j->jam_ke_mulai, 'jam_ke_selesai' => $j->jam_ke_selesai, 'guru_terjadwal_id' => $j->guru_id,
        ];

        $baru = $jadwal->except($ada->keys()->all())->map(fn ($j) => $salin($j) + [
            'sekolah_id' => SekolahSaatIni::id(), 'jadwal_id' => $j->id, 'tanggal' => $hari,
            'created_at' => now(), 'updated_at' => now(),
        ])->values()->all();

        if ($baru) {
            Sesi::query()->insertOrIgnore($baru);
        }

        // Sesi yang belum terjadi masih mengikuti perubahan jadwal; riwayat tidak pernah diubah.
        foreach ($ada->where('status', 'terjadwal') as $sesi) {
            if ($j = $jadwal->get($sesi->jadwal_id)) {
                $sesi->fill($salin($j));
                $sesi->isDirty() && $sesi->save();
            } else {
                $sesi->delete();
            }
        }
    }

    /** Sesi belum dimulai: beri status guru_izin bila ada izin, atau kosong bila jendela mulainya sudah lewat. */
    private function tandaiTerlewat(Carbon $tanggal): void
    {
        $hari = $tanggal->toDateString();
        $terjadwal = Sesi::query()->whereDate('tanggal', $hari)->where('status', 'terjadwal')->get();

        if ($terjadwal->isEmpty()) {
            return;
        }

        $izin = IzinGuru::query()->where('status', 'disetujui')->whereDate('mulai', '<=', $hari)->whereDate('selesai', '>=', $hari)->get()->groupBy('guru_id');
        $menit = Pengaturan::ambil()->jendela_menit;
        $sekarang = now()->startOfMinute();

        $status = $terjadwal->groupBy(function (Sesi $s) use ($izin, $menit, $sekarang) {
            if ($izin->get($s->guru_terjadwal_id)?->contains(fn (IzinGuru $i) => $i->mengenai($s))) {
                return 'guru_izin';
            }

            return $sekarang->gt($s->waktuMulai()->addMinutes($menit)) ? 'kosong' : 'terjadwal';
        });

        foreach (['guru_izin', 'kosong'] as $baru) {
            if ($status->has($baru)) {
                // syarat status diulang agar sesi yang baru saja dimulai tidak tertimpa
                Sesi::query()->whereKey($status[$baru]->modelKeys())->where('status', 'terjadwal')->update(['status' => $baru]);
            }
        }
    }
}
