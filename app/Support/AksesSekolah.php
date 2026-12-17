<?php

namespace App\Support;

use App\Models\Siakad\Langganan;
use App\Models\Siakad\Sekolah;
use Illuminate\Support\Carbon;

/**
 * Hak akses sekolah berdasarkan langganan. Disalin dari AksesSekolah dan Sekolah::statusLangganan() milik SIAKAD;
 * bila aturan di sana berubah, ubah juga di sini.
 */
class AksesSekolah
{
    public const MODUL = 'absensi';

    /** @return array{modul_tersedia: bool, baca_saja: bool, pesan_baca_saja: ?string} */
    public static function untuk(Sekolah $sekolah): array
    {
        if ($sekolah->tanpa_batas) {
            return ['modul_tersedia' => true, 'baca_saja' => false, 'pesan_baca_saja' => null];
        }

        /** @var Langganan|null $terkini */
        $terkini = $sekolah->langganan()->where('status', 'aktif')->orderByDesc('berakhir')->orderByDesc('id')->with('paket.modul')->first();

        $pesan = match (true) {
            $terkini === null => 'Sekolah belum memiliki langganan aktif sehingga situs dalam mode baca-saja. Perubahan data ditolak sampai langganan diaktifkan.',
            self::lewatTenggang($terkini->berakhir) => 'Langganan sekolah berakhir pada '.$terkini->berakhir->translatedFormat('d F Y').' dan masa tenggang telah habis. Situs dalam mode baca-saja: perubahan data ditolak sampai langganan diperpanjang.',
            default => null,
        };

        return [
            'modul_tersedia' => (bool) $terkini?->paket?->modul->contains('kode', self::MODUL),
            'baca_saja' => $pesan !== null,
            'pesan_baca_saja' => $pesan,
        ];
    }

    private static function lewatTenggang(Carbon $berakhir): bool
    {
        return today()->gt($berakhir->copy()->startOfDay()->addDays(Sekolah::TENGGANG_HARI));
    }
}
