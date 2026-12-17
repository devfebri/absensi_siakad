<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hadir\Sesi;
use App\Models\Siakad\Guru;
use App\Services\KelolaSesi;
use App\Services\PembuatSesi;
use App\Services\TandaPresensi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SesiController extends Controller
{
    public function index(Request $request, PembuatSesi $pembuat, TandaPresensi $tanda): View
    {
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.today()->addDays(14)->toDateString()]]);
        $tanggal = Carbon::parse($request->query('tanggal', today()->toDateString()));

        $daftar = $pembuat->untukTanggal($tanggal);

        return view('admin.sesi', ['tanggal' => $tanggal, 'daftar' => $daftar, 'tanda' => $tanda->untuk($daftar), 'guru' => Guru::query()->orderBy('nama_guru')->get()]);
    }

    public function bukakan(Request $request, Sesi $sesi, KelolaSesi $kelola): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:255'], 'guru_id' => ['nullable', 'integer']]);
        $kelola->bukakan($sesi, $request->user(), $data['alasan'], $data['guru_id'] ?? null);

        return back()->with('pesan_sukses', 'Kelas dibuka.');
    }

    public function pengganti(Request $request, Sesi $sesi, KelolaSesi $kelola): RedirectResponse
    {
        $data = $request->validate(['guru_id' => ['nullable', 'integer']]);
        $kelola->tunjukPengganti($sesi, $request->user(), $data['guru_id'] ?? null);

        return back()->with('pesan_sukses', 'Guru pengganti disimpan.');
    }

    public function libur(Request $request, Sesi $sesi, KelolaSesi $kelola): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:255']]);
        $kelola->liburkan($sesi, $request->user(), $data['alasan']);

        return back()->with('pesan_sukses', 'Sesi ditandai libur.');
    }
}
