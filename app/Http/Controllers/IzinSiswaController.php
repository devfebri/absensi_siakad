<?php

namespace App\Http\Controllers;

use App\Models\Hadir\IzinSiswa;
use App\Models\Siakad\Siswa;
use App\Services\KelolaIzinSiswa;
use App\Support\Lampiran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pengajuan izin oleh siswa atau orang tua, dan persetujuannya oleh wali kelas. */
class IzinSiswaController extends Controller
{
    public function __construct(private readonly KelolaIzinSiswa $kelola) {}

    public function siswa(Request $request): View
    {
        $anak = $this->diriSendiri($request);

        return view('izin-siswa.ajukan', ['anak' => $anak, 'aksi' => route('siswa.izin.ajukan'), 'daftar' => $this->riwayat($anak)]);
    }

    public function siswaAjukan(Request $request): RedirectResponse
    {
        return $this->simpan($request, $this->diriSendiri($request)->first()->id);
    }

    public function ortu(Request $request): View
    {
        return view('izin-siswa.ajukan', ['anak' => $this->anak($request), 'aksi' => route('ortu.izin.ajukan'), 'daftar' => null]);
    }

    public function ortuStatus(Request $request): View
    {
        return view('izin-siswa.status', ['daftar' => $this->riwayat($this->anak($request))]);
    }

    public function ortuAjukan(Request $request): RedirectResponse
    {
        $siswaId = (int) $request->validate(['siswa_id' => ['required', 'integer']])['siswa_id'];
        abort_unless($this->anak($request)->contains('id', $siswaId), 403, 'Anda hanya bisa mengajukan izin untuk anak Anda.');

        return $this->simpan($request, $siswaId);
    }

    public function daftarPersetujuan(Request $request): View
    {
        return view('izin-siswa.persetujuan', [
            'daftar' => $this->kelola->untukPemutus($request->user())->with('siswa.rombel')
                ->orderByRaw("status = 'diajukan' desc")->latest('id')->paginate(20),
        ]);
    }

    public function putuskan(Request $request, IzinSiswa $izin): RedirectResponse
    {
        $data = $request->validate(['keputusan' => ['required', Rule::in(['setuju', 'tolak'])], 'catatan' => ['nullable', 'string', 'max:255']]);
        $this->kelola->putuskan($izin, $request->user(), $data['keputusan'] === 'setuju', $data['catatan'] ?? null);

        return back()->with('pesan_sukses', $data['keputusan'] === 'setuju' ? 'Izin disetujui.' : 'Izin ditolak.');
    }

    private function simpan(Request $request, int $siswaId): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['izin', 'sakit'])],
            'mulai' => ['required', 'date_format:Y-m-d'],
            'selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai'],
            'keterangan' => ['required', 'string', 'max:500'],
            'lampiran' => Lampiran::ATURAN,
        ]);
        $this->kelola->ajukan($siswaId, $request->user(), $data, $request->file('lampiran'));

        return back()->with('pesan_sukses', 'Pengajuan izin dikirim ke wali kelas.');
    }

    /** @return Collection<int, Siswa> */
    private function diriSendiri(Request $request): Collection
    {
        $siswa = $request->user()->siswa;
        abort_unless($siswa && $siswa->status === 'aktif', 403, 'Akun Anda tidak terhubung dengan data siswa aktif.');

        return collect([$siswa]);
    }

    /** @return Collection<int, Siswa> */
    private function anak(Request $request): Collection
    {
        return $request->user()->orangTua?->anak()->aktif()->orderBy('nama_siswa')->get() ?? collect();
    }

    private function riwayat(Collection $anak)
    {
        return IzinSiswa::query()->with('siswa.rombel')->whereIn('siswa_id', $anak->pluck('id'))->latest('id')->paginate(20);
    }
}
