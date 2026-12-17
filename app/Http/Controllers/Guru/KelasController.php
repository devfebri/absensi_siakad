<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Hadir\Sesi;
use App\Services\MulaiKelas;
use App\Services\SesiGuru;
use App\Support\Pengaturan;
use App\Support\QrRuang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function jadwal(Request $request, SesiGuru $sesiGuru): View
    {
        return view('guru.jadwal', $sesiGuru->hariIni($request->user()->guru?->id) + ['pengaturan' => Pengaturan::ambil()]);
    }

    /** Tujuan QR ruang bila dipindai dengan kamera HP. */
    public function qr(Request $request, SesiGuru $sesiGuru, string $token): View
    {
        $rombelId = (int) strtok($token, '.');
        abort_unless(QrRuang::sah($token, $rombelId), 403, 'QR ini sudah tidak berlaku. Gunakan QR terbaru di ruang kelas.');

        $daftar = $sesiGuru->hariIni($request->user()->guru?->id);

        return view('guru.jadwal', [
            'tanda' => $daftar['tanda'],
            'milik' => $daftar['milik']->where('rombel_id', $rombelId),
            'bisaDigantikan' => $daftar['bisaDigantikan']->where('rombel_id', $rombelId),
            'pengaturan' => Pengaturan::ambil(),
            'tokenQr' => $token,
        ]);
    }

    public function mulai(Request $request, Sesi $sesi, MulaiKelas $mulai): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:255'], 'qr' => ['nullable', 'string', 'max:500']]);
        // isi QR yang dipindai berupa alamat; tokennya adalah bagian terakhir
        $token = isset($data['qr']) ? basename(parse_url($data['qr'], PHP_URL_PATH) ?: '') : null;

        $mulai->jalankan($sesi, $request->user(), $data['alasan'] ?? null, $token, $request->ip());

        return redirect()->route('guru.sesi', ['sesi' => $sesi->id])->with('pesan_sukses', 'Kelas dimulai.');
    }

    public function jurnal(Request $request, Sesi $sesi): RedirectResponse
    {
        abort_unless($sesi->status === 'dimulai' && $sesi->guru_pengajar_id === $request->user()->guru?->id, 403, 'Jurnal hanya bisa diisi oleh guru yang mengajar.');
        abort_if($sesi->terkunci(), 403, 'Sesi sudah dikunci admin.');
        $data = $request->validate(['jurnal' => ['nullable', 'string', 'max:500']]);
        $sesi->update(['jurnal' => $data['jurnal'] ?? null]);

        return back()->with('pesan_sukses', 'Jurnal disimpan.');
    }
}
