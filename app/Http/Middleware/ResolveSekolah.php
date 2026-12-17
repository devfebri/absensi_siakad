<?php

namespace App\Http\Middleware;

use App\Models\Siakad\Sekolah;
use App\Support\SekolahSaatIni;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/** Menentukan sekolah dari {kode} di URL (= sekolah.subdomain) dan memasangnya sebagai konteks. */
class ResolveSekolah
{
    public function handle(Request $request, Closure $next)
    {
        $sekolah = Sekolah::query()->where('subdomain', (string) $request->route('kode'))->first();
        abort_unless($sekolah, 404, 'Sekolah tidak ditemukan.');
        abort_unless($sekolah->status === 'aktif', 403, 'Sekolah ini sedang dinonaktifkan. Hubungi pengelola sekolah.');

        SekolahSaatIni::set($sekolah);
        $request->attributes->set('sekolah', $sekolah);
        // {kode} tidak ikut menjadi argumen controller; URL::defaults tetap mengisinya untuk route().
        $request->route()->forgetParameter('kode');
        URL::defaults(['kode' => $sekolah->subdomain]);
        view()->share('sekolah', $sekolah);

        try {
            return $next($request);
        } finally {
            SekolahSaatIni::set(null);
        }
    }
}
