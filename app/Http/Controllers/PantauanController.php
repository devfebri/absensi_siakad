<?php

namespace App\Http\Controllers;

use App\Models\Hadir\Pakaian;
use App\Models\Hadir\PresensiSiswa;
use App\Models\Hadir\Sesi;
use App\Services\DaftarSiswa;
use App\Services\Pantauan;
use App\Services\TandaPresensi;
use App\Support\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantauan kepala sekolah dan admin. Seluruhnya hanya baca. */
class PantauanController extends Controller
{
    public function index(Request $request, Pantauan $pantauan): View
    {
        // permintaan penyegaran otomatis hanya butuh isinya
        return view($request->hasHeader('X-Segarkan') ? 'pantauan._isi' : 'pantauan.index', $pantauan->hariIni());
    }

    public function sesi(Sesi $sesi, DaftarSiswa $daftar, TandaPresensi $tanda): View
    {
        $sesi->load(['rombel', 'mapel', 'guruTerjadwal', 'guruPengganti', 'guruPengajar']);
        $pengaturan = Pengaturan::ambil();

        return view('pantauan.sesi', [
            'sesi' => $sesi,
            'siswa' => $daftar->untuk($sesi),
            'presensi' => PresensiSiswa::query()->where('sesi_id', $sesi->id)->get()->keyBy('siswa_id'),
            'pakaian' => Pakaian::query()->where('sesi_id', $sesi->id)->get()->groupBy('siswa_id'),
            'item' => Pengaturan::namaItem($pengaturan),
            'tanda' => $tanda->untuk(collect([$sesi]))[$sesi->id] ?? null,
        ]);
    }
}
