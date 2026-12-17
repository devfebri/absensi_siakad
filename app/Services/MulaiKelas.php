<?php

namespace App\Services;

use App\Exceptions\AturanDilanggar;
use App\Models\Hadir\Log;
use App\Models\Hadir\Sesi;
use App\Models\User;
use App\Support\JaringanSekolah;
use App\Support\Pengaturan;
use App\Support\QrRuang;
use Illuminate\Support\Facades\DB;

/** Aturan "Mulai Kelas" oleh guru. Semua waktu memakai jam server. */
class MulaiKelas
{
    public function __construct(private readonly DaftarSiswa $daftar) {}

    public function jalankan(Sesi $sesi, User $user, ?string $alasanPengganti = null, ?string $tokenQr = null, ?string $ip = null): Sesi
    {
        $guru = $user->guru;
        if (! $guru || ! $user->punyaPeran('guru', 'wali_kelas')) {
            throw new AturanDilanggar('Hanya guru yang bisa memulai kelas.');
        }

        $pengaturan = Pengaturan::ambil();

        if (! $sesi->tanggal->isToday()) {
            throw new AturanDilanggar('Kelas hanya bisa dimulai pada tanggalnya.');
        }
        if (! $sesi->dalamJendela($pengaturan->jendela_menit)) {
            throw new AturanDilanggar(now()->lt($sesi->waktuMulai())
                ? "Kelas baru bisa dimulai {$pengaturan->jendela_menit} menit sebelum jam pelajaran."
                : "Batas mulai kelas ({$pengaturan->jendela_menit} menit setelah jam pelajaran) sudah lewat. Minta admin membukakan.");
        }
        if ($pengaturan->jaringan_aktif && ! JaringanSekolah::mencakup($pengaturan, $ip)) {
            throw new AturanDilanggar('Mulai Kelas hanya bisa dilakukan dari jaringan sekolah.');
        }
        if ($pengaturan->qr_aktif && ! QrRuang::sah((string) $tokenQr, $sesi->rombel_id)) {
            throw new AturanDilanggar('Scan QR yang tertempel di ruang kelas ini. QR lama atau QR kelas lain tidak berlaku.');
        }

        return DB::transaction(function () use ($sesi, $guru, $user, $alasanPengganti, $pengaturan, $ip) {
            // dikunci agar ketukan ganda atau dua guru sekaligus tidak saling menimpa
            $sesi = Sesi::query()->lockForUpdate()->findOrFail($sesi->id);

            if ($sesi->status === 'dimulai') {
                if ($sesi->guru_pengajar_id === $guru->id) {
                    return $sesi;
                }
                throw new AturanDilanggar('Kelas ini sudah dimulai oleh guru lain.');
            }
            if ($sesi->status === 'libur') {
                throw new AturanDilanggar('Sesi ini ditandai libur.');
            }

            $miliknya = $sesi->penanggungJawabId() === $guru->id;
            $alasanPengganti = trim((string) $alasanPengganti);

            if ($miliknya && $sesi->status === 'guru_izin') {
                throw new AturanDilanggar('Anda tercatat izin pada jam ini.');
            }
            if (! $miliknya && $alasanPengganti === '') {
                throw new AturanDilanggar('Ini bukan jadwal Anda. Isi alasan untuk menggantikan.');
            }

            $sebelum = ['status' => $sesi->status];
            $sesi->fill([
                'status' => 'dimulai',
                'guru_pengajar_id' => $guru->id,
                'dimulai_pada' => now(),
                'terlambat_menit' => max(0, (int) floor($sesi->waktuMulai()->diffInMinutes(now(), false))),
                'cara_mulai' => $pengaturan->qr_aktif ? 'qr_ruang' : 'tombol',
                'ip_mulai' => $ip,
                'alasan_pengganti' => $miliknya ? null : $alasanPengganti,
            ])->save();

            Log::catat($miliknya ? 'sesi.mulai' : 'sesi.gantikan', $sesi, $user->id, $sebelum, ['status' => 'dimulai', 'guru_pengajar_id' => $guru->id], $sesi->alasan_pengganti);

            $this->daftar->isiIzin($sesi, $user->id);

            return $sesi;
        });
    }
}
