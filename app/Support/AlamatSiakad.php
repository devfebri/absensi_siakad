<?php

namespace App\Support;

use App\Models\Siakad\Sekolah;

/** Alamat halaman SIAKAD milik satu sekolah. Selalu memakai subdomain agar cookie session ikut terkirim. */
class AlamatSiakad
{
    public static function untuk(Sekolah $sekolah, string $path = '/'): string
    {
        return request()->getScheme().'://'.$sekolah->subdomain.'.'.config('ruanghadir.domain_utama').'/'.ltrim($path, '/');
    }

    public static function login(Sekolah $sekolah, string $kembaliKe): string
    {
        return self::untuk($sekolah, 'login').'?redirect='.urlencode($kembaliKe);
    }
}
