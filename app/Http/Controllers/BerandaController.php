<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\KelolaIzinSiswa;
use App\Services\SesiGuru;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(Request $request, SesiGuru $sesiGuru, KelolaIzinSiswa $izin): View
    {
        $panel = $request->user()->panelAktif();
        $data = $panel === 'guru' ? $sesiGuru->hariIni($request->user()->guru?->id) + ['pengaturan' => Pengaturan::ambil()] : [];

        if ($panel === 'guru' && $request->user()->punyaPeran('wali_kelas')) {
            $data['pengajuan'] = $izin->untukPemutus($request->user())->with('siswa.rombel')->where('status', 'diajukan')->latest('id')->limit(5)->get();
        }

        return view('beranda', ['panel' => $panel] + $data);
    }

    public function gantiPanel(Request $request, string $panel): RedirectResponse
    {
        abort_unless(in_array($panel, $request->user()->panelTersedia(), true), 403, 'Anda tidak memiliki akses ke tampilan itu.');
        $request->session()->put('hadir_panel', $panel);

        return redirect()->route('beranda')->with('pesan_sukses', 'Tampilan '.User::PANEL_NAMA[$panel].' dipilih.');
    }
}
