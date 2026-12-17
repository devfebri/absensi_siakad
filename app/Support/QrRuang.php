<?php

namespace App\Support;

use App\Models\Hadir\QrRuang as Model;

/**
 * Isi QR ruang: alamat Ruang Hadir berisi token "rombel.versi.tanda" (HMAC rombel, sekolah, versi).
 * Menaikkan versi membuat semua QR lama tidak berlaku.
 */
class QrRuang
{
    public static function token(int $rombelId, ?int $versi = null): string
    {
        $versi ??= self::versi($rombelId);

        return $rombelId.'.'.$versi.'.'.hash_hmac('sha256', 'qr-ruang|'.SekolahSaatIni::id().'|'.$rombelId.'|'.$versi, (string) config('app.key'));
    }

    public static function sah(string $token, int $rombelId): bool
    {
        return hash_equals(self::token($rombelId), $token);
    }

    private static function versi(int $rombelId): int
    {
        return (int) (Model::query()->where('rombel_id', $rombelId)->value('versi') ?? 1);
    }
}
