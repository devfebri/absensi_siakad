<?php

namespace App\Services;

use App\Exceptions\AturanDilanggar;
use App\Models\Hadir\KunciPresensi;
use App\Models\Hadir\Log;
use App\Models\Hadir\Sesi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Kunci presensi oleh admin. Tidak ada kunci otomatis; membuka kunci selalu butuh alasan. */
class KelolaKunci
{
    public function sampai(): ?Carbon
    {
        return KunciPresensi::query()->value('kunci_sampai');
    }

    /** Sesi yang sudah lewat tetapi belum diisi guru, yang akan ikut terkunci. */
    public function belumDiisi(Carbon $sampai): int
    {
        $dari = $this->sampai();

        return Sesi::query()->where('status', 'dimulai')->whereNull('presensi_pertama_pada')
            ->whereDate('tanggal', '<=', $sampai->toDateString())
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>', $dari->toDateString()))
            ->get()->filter(fn (Sesi $s) => now()->gt($s->waktuSelesai()))->count();
    }

    /** @param Carbon|null $sampai null = hapus kunci tanggal */
    public function aturSampai(User $admin, ?Carbon $sampai, ?string $alasan = null): void
    {
        $alasan = trim((string) $alasan) ?: null;

        DB::transaction(function () use ($admin, $sampai, $alasan) {
            $kunci = KunciPresensi::query()->lockForUpdate()->first();
            $lama = $kunci?->kunci_sampai;
            $membuka = $lama && (! $sampai || $sampai->lt($lama));

            if ($membuka && ! $alasan) {
                throw new AturanDilanggar('Alasan wajib diisi untuk membuka kunci.');
            }

            $kunci ??= new KunciPresensi;
            $kunci->fill(['kunci_sampai' => $sampai, 'diubah_oleh' => $admin->id])->save();
            Log::catat($membuka ? 'kunci.buka_tanggal' : 'kunci.tanggal', $kunci, $admin->id, ['kunci_sampai' => $lama?->toDateString()], ['kunci_sampai' => $sampai?->toDateString()], $alasan);

            // kunci baru juga berlaku untuk sesi yang sebelumnya dibuka satu per satu
            if ($sampai && ! $membuka) {
                Sesi::query()->where('kunci', 'dibuka')->whereDate('tanggal', '<=', $sampai->toDateString())->update(['kunci' => 'ikut_tanggal']);
            }
        });
    }

    public function sesi(Sesi $sesi, User $admin, bool $kunci, ?string $alasan = null): void
    {
        $alasan = trim((string) $alasan) ?: null;

        if (! $kunci && ! $alasan) {
            throw new AturanDilanggar('Alasan wajib diisi untuk membuka kunci.');
        }

        DB::transaction(function () use ($sesi, $admin, $kunci, $alasan) {
            $sesi = Sesi::query()->lockForUpdate()->findOrFail($sesi->id);
            $sebelum = ['kunci' => $sesi->kunci];
            $sesi->update(['kunci' => $kunci ? 'dikunci' : 'dibuka', 'dikunci_pada' => $kunci ? now() : null, 'dikunci_oleh' => $kunci ? $admin->id : null]);
            Log::catat($kunci ? 'kunci.sesi' : 'kunci.buka_sesi', $sesi, $admin->id, $sebelum, ['kunci' => $sesi->kunci], $alasan);
        });
    }
}
