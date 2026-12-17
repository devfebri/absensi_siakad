<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Pengguna harus milik sekolah pada URL dan masih aktif.
 * Session tidak dihapus di sini karena dipakai bersama SIAKAD.
 */
class PastikanPenggunaSekolah
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        abort_unless($user->aktif, 403, 'Akun Anda sudah dinonaktifkan. Hubungi admin sekolah.');
        abort_unless((int) $user->sekolah_id === (int) $request->attributes->get('sekolah')->id, 403, 'Akun Anda tidak terdaftar di sekolah ini. Masuk lewat SIAKAD sekolah Anda.');
        abort_unless($user->panelTersedia(), 403, 'Peran akun Anda tidak memiliki akses ke Ruang Hadir.');

        return $next($request);
    }
}
