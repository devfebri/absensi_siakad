<?php

namespace App\Http\Controllers;

use App\Models\Hadir\Pakaian;
use App\Models\Hadir\PresensiSiswa;
use App\Models\Hadir\Sesi;
use App\Services\Rekap;
use App\Support\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Riwayat kehadiran dan catatan pakaian milik siswa yang sedang masuk (hanya dirinya sendiri). */
class SiswaController extends Controller
{
    public function riwayat(Request $request, Rekap $rekap): View
    {
        $siswaId = $this->siswaId($request);
        $bulan = $this->bulan($request);

        return view('siswa.riwayat', [
            'bulan' => $bulan,
            'ringkas' => $rekap->siswa($bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth(), siswaId: $siswaId)->first(),
            'daftar' => PresensiSiswa::query()->where('siswa_id', $siswaId)->whereIn('sesi_id', $this->sesiBulan($bulan)->select('id'))->get()
                ->map(fn (PresensiSiswa $p) => ['status' => $p->status, 'sesi_id' => $p->sesi_id])->pluck('status', 'sesi_id'),
            'sesi' => $this->sesiBulan($bulan)->with('mapel')->whereHas('presensi', fn ($q) => $q->where('siswa_id', $siswaId))
                ->orderByDesc('tanggal')->orderBy('jam_mulai')->get(),
        ]);
    }

    public function pakaian(Request $request): View
    {
        $siswaId = $this->siswaId($request);
        $bulan = $this->bulan($request);
        $catatan = Pakaian::query()->where('siswa_id', $siswaId)->whereIn('sesi_id', $this->sesiBulan($bulan)->select('id'))->get()->groupBy('sesi_id');

        return view('siswa.pakaian', [
            'bulan' => $bulan,
            'catatan' => $catatan,
            'item' => Pengaturan::namaItem(Pengaturan::ambil()),
            'sesi' => Sesi::query()->with('mapel')->whereIn('id', $catatan->keys())->orderByDesc('tanggal')->orderBy('jam_mulai')->get(),
        ]);
    }

    private function siswaId(Request $request): int
    {
        return $request->user()->siswa?->id ?? abort(403, 'Akun Anda tidak terhubung dengan data siswa.');
    }

    private function bulan(Request $request): Carbon
    {
        $data = $request->validate(['bulan' => ['nullable', 'date_format:Y-m']]);

        return isset($data['bulan']) ? Carbon::createFromFormat('!Y-m', $data['bulan']) : today()->startOfMonth();
    }

    private function sesiBulan(Carbon $bulan)
    {
        return Sesi::query()->whereDate('tanggal', '>=', $bulan->copy()->startOfMonth()->toDateString())
            ->whereDate('tanggal', '<=', $bulan->copy()->endOfMonth()->toDateString());
    }
}
