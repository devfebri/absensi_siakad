<?php

namespace App\Services;

use App\Models\Hadir\HariLibur;
use App\Models\Hadir\Log;
use App\Models\Hadir\Sesi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Hari libur sekolah. Sesi yang sudah dimulai tidak pernah diubah. */
class KelolaLibur
{
    public function __construct(private readonly PembuatSesi $pembuat) {}

    /** @return int jumlah sesi dalam rentang yang sudah terlanjur dimulai */
    public function tambah(User $admin, Carbon $mulai, Carbon $selesai, string $keterangan): int
    {
        return DB::transaction(function () use ($admin, $mulai, $selesai, $keterangan) {
            $libur = HariLibur::query()->create([
                'tanggal_mulai' => $mulai->toDateString(), 'tanggal_selesai' => $selesai->toDateString(),
                'keterangan' => $keterangan, 'dibuat_oleh' => $admin->id,
            ]);
            $this->sesi($mulai, $selesai)->whereIn('status', ['terjadwal', 'kosong', 'guru_izin'])->update(['status' => 'libur']);
            Log::catat('libur.tambah', $libur, $admin->id, null, $this->isi($libur));

            return $this->sesi($mulai, $selesai)->where('status', 'dimulai')->count();
        });
    }

    public function hapus(User $admin, HariLibur $libur): void
    {
        $tanggal = DB::transaction(function () use ($admin, $libur) {
            Log::catat('libur.hapus', $libur, $admin->id, $this->isi($libur));
            $libur->delete();

            // sesi yang diliburkan satu per satu oleh admin, atau masih tertutup libur lain, tetap libur
            $manual = Log::query()->where('aksi', 'sesi.libur')->whereNotNull('sesi_id')->pluck('sesi_id');
            $lain = HariLibur::query()->get();
            $pulih = $this->sesi($libur->tanggal_mulai, $libur->tanggal_selesai)->where('status', 'libur')->whereNotIn('id', $manual)->get()
                ->reject(fn (Sesi $s) => $lain->contains(fn (HariLibur $l) => $s->tanggal->betweenIncluded($l->tanggal_mulai, $l->tanggal_selesai)));
            Sesi::query()->whereKey($pulih->modelKeys())->update(['status' => 'terjadwal']);

            return $pulih->map(fn (Sesi $s) => $s->tanggal->toDateString())->unique();
        });

        // tentukan lagi statusnya (kosong atau izin guru)
        $tanggal->each(fn (string $hari) => $this->pembuat->untukTanggal(Carbon::parse($hari)));
    }

    private function sesi(Carbon $mulai, Carbon $selesai)
    {
        return Sesi::query()->whereDate('tanggal', '>=', $mulai->toDateString())->whereDate('tanggal', '<=', $selesai->toDateString());
    }

    private function isi(HariLibur $libur): array
    {
        return ['mulai' => $libur->tanggal_mulai->toDateString(), 'selesai' => $libur->tanggal_selesai->toDateString(), 'keterangan' => $libur->keterangan];
    }
}
