<?php

namespace App\Support;

use App\Models\Siakad\Sekolah;
use Closure;

/**
 * Konteks sekolah yang sedang dilayani oleh request atau job ini.
 * Tanpa konteks, SekolahScope tidak mengembalikan baris apa pun (gagal aman).
 */
class SekolahSaatIni
{
    private static ?Sekolah $sekolah = null;

    public static function set(?Sekolah $sekolah): void
    {
        self::$sekolah = $sekolah;
    }

    public static function get(): ?Sekolah
    {
        return self::$sekolah;
    }

    public static function id(): ?int
    {
        return self::$sekolah?->id;
    }

    /** Jalankan $fn dalam konteks sekolah tertentu (job, command, test), lalu pulihkan konteks semula. */
    public static function jalankanUntuk(Sekolah $sekolah, Closure $fn): mixed
    {
        $sebelumnya = self::$sekolah;
        self::$sekolah = $sekolah;

        try {
            return $fn();
        } finally {
            self::$sekolah = $sebelumnya;
        }
    }
}
