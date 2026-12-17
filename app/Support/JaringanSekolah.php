<?php

namespace App\Support;

use App\Models\Hadir\Pengaturan;
use Symfony\Component\HttpFoundation\IpUtils;

class JaringanSekolah
{
    public static function mencakup(Pengaturan $pengaturan, ?string $ip): bool
    {
        return $ip !== null && IpUtils::checkIp($ip, $pengaturan->ip_sekolah ?? []);
    }
}
