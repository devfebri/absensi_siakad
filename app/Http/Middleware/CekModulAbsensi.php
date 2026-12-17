<?php

namespace App\Http\Middleware;

use App\Support\AksesSekolah;
use Closure;
use Illuminate\Http\Request;

/** Menegakkan paket langganan: modul absensi harus ada, dan mode baca-saja menolak semua perubahan data. */
class CekModulAbsensi
{
    /** Rute POST yang hanya mengubah session, jadi tetap boleh saat baca-saja. */
    private const BOLEH_SAAT_BACA_SAJA = ['panel.ganti'];

    public function handle(Request $request, Closure $next)
    {
        $akses = AksesSekolah::untuk($request->attributes->get('sekolah'));

        if (! $akses['modul_tersedia']) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Fitur presensi tidak termasuk dalam paket langganan sekolah Anda.'], 403)
                : response()->view('modul-tidak-tersedia', [], 403);
        }

        view()->share('bacaSaja', $akses['baca_saja']);

        if ($akses['baca_saja'] && ! $request->isMethodSafe() && ! $request->routeIs(...self::BOLEH_SAAT_BACA_SAJA)) {
            return $request->expectsJson()
                ? response()->json(['message' => $akses['pesan_baca_saja'], 'baca_saja' => true], 403)
                : back()->with('pesan_galat', $akses['pesan_baca_saja']);
        }

        return $next($request);
    }
}
