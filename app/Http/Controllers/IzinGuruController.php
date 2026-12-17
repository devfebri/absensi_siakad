<?php

namespace App\Http\Controllers;

use App\Models\Hadir\IzinGuru;
use App\Models\Siakad\Guru;
use App\Services\KelolaIzinGuru;
use App\Support\Lampiran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "Izin Saya" untuk guru, serta persetujuan izin guru oleh kepala sekolah dan admin. */
class IzinGuruController extends Controller
{
    public function saya(Request $request): View
    {
        return view('izin-guru.saya', ['daftar' => IzinGuru::query()->where('guru_id', $this->guruSaya($request))->latest('id')->paginate(20)]);
    }

    public function ajukan(Request $request, KelolaIzinGuru $kelola): RedirectResponse
    {
        $kelola->ajukan($this->guruSaya($request), $request->user(), $this->data($request));

        return back()->with('pesan_sukses', 'Pengajuan izin dikirim.');
    }

    public function index(Request $request): View
    {
        return view('izin-guru.index', [
            'daftar' => IzinGuru::query()->with('guru')->orderByRaw("status = 'diajukan' desc")->latest('id')->paginate(20),
            'guru' => $request->user()->punyaPeran('admin') ? Guru::query()->orderBy('nama_guru')->get() : collect(),
        ]);
    }

    public function ajukanUntuk(Request $request, KelolaIzinGuru $kelola): RedirectResponse
    {
        $guruId = (int) $request->validate(['guru_id' => ['required', 'integer']])['guru_id'];
        abort_unless(Guru::query()->whereKey($guruId)->exists(), 404);
        $kelola->ajukan($guruId, $request->user(), $this->data($request));

        return back()->with('pesan_sukses', 'Pengajuan izin dicatat. Setujui agar berlaku.');
    }

    public function putuskan(Request $request, IzinGuru $izin, KelolaIzinGuru $kelola): RedirectResponse
    {
        $data = $request->validate(['keputusan' => ['required', Rule::in(['setuju', 'tolak'])], 'catatan' => ['nullable', 'string', 'max:255']]);
        $kelola->putuskan($izin, $request->user(), $data['keputusan'] === 'setuju', $data['catatan'] ?? null);

        return back()->with('pesan_sukses', $data['keputusan'] === 'setuju' ? 'Izin disetujui.' : 'Izin ditolak.');
    }

    private function guruSaya(Request $request): int
    {
        return $request->user()->guru?->id ?? abort(403, 'Akun Anda tidak terhubung dengan data guru.');
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'jenis' => ['required', Rule::in(['sakit', 'izin', 'dinas'])],
            'mulai' => ['required', 'date_format:Y-m-d'],
            'selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai'],
            'jam_mulai' => ['nullable', 'date_format:H:i', 'required_with:jam_selesai'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'required_with:jam_mulai', 'after:jam_mulai'],
            'alasan' => ['required', 'string', 'max:500'],
            'lampiran' => Lampiran::ATURAN,
        ]);
    }
}
