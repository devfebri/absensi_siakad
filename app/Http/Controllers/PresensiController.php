<?php

namespace App\Http\Controllers;

use App\Models\Hadir\Pakaian;
use App\Models\Hadir\PresensiSiswa;
use App\Models\Hadir\Sesi;
use App\Services\CatatPresensi;
use App\Services\DaftarSiswa;
use App\Support\Pengaturan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Layar presensi dan penyimpanan otomatis per ketukan. */
class PresensiController extends Controller
{
    public function __construct(private readonly CatatPresensi $catat, private readonly DaftarSiswa $daftar) {}

    public function guru(Request $request, Sesi $sesi): View
    {
        $guruId = $request->user()->guru?->id;
        abort_unless($guruId && ($sesi->penanggungJawabId() === $guruId || $sesi->guru_pengajar_id === $guruId), 403, 'Ini bukan kelas Anda.');

        return $this->layar($request, $sesi);
    }

    public function admin(Request $request, Sesi $sesi): View
    {
        return $this->layar($request, $sesi);
    }

    public function tandai(Request $request, Sesi $sesi): JsonResponse
    {
        $data = $request->validate(['siswa_id' => ['required', 'integer'], 'status' => ['required', Rule::in(array_keys(CatatPresensi::STATUS))]]);
        $this->catat->tandai($sesi, $request->user(), (int) $data['siswa_id'], $data['status']);

        return response()->json(['ok' => true]);
    }

    public function semuaHadir(Request $request, Sesi $sesi): JsonResponse
    {
        return response()->json(['ok' => true, 'ditandai' => $this->catat->semuaHadir($sesi, $request->user())]);
    }

    public function pakaian(Request $request, Sesi $sesi): JsonResponse
    {
        $data = $request->validate(['siswa_id' => ['required', 'integer'], 'item' => ['required', 'string', 'max:30'], 'tidak_lengkap' => ['required', 'boolean']]);
        $this->catat->pakaian($sesi, $request->user(), (int) $data['siswa_id'], $data['item'], (bool) $data['tidak_lengkap']);

        return response()->json(['ok' => true]);
    }

    private function layar(Request $request, Sesi $sesi): View
    {
        $sesi->load(['rombel', 'mapel']);
        $user = $request->user();

        if ($sesi->status !== 'dimulai') {
            return view('presensi', ['sesi' => $sesi, 'data' => null]);
        }

        $this->daftar->isiIzin($sesi, $user->id);
        $pengaturan = Pengaturan::ambil();
        $siswa = $this->daftar->untuk($sesi);
        $presensi = PresensiSiswa::query()->where('sesi_id', $sesi->id)->get()->keyBy('siswa_id');
        $periksa = $this->daftar->periksaPakaian($sesi, $pengaturan);
        $pakaian = $periksa ? Pakaian::query()->where('sesi_id', $sesi->id)->get()->groupBy('siswa_id') : collect();
        $menunggu = $this->daftar->izin($sesi, 'diajukan')->whereIn('siswa_id', $siswa->modelKeys())->pluck('siswa_id')->flip();
        $bolehUbah = $this->catat->bolehUbah($sesi, $user) && ! view()->shared('bacaSaja');

        return view('presensi', ['sesi' => $sesi, 'data' => [
            'kunciAntrean' => "hadir:{$sesi->sekolah_id}:{$sesi->id}:{$user->id}",
            'bolehUbah' => $bolehUbah,
            'url' => [
                'tandai' => route('presensi.tandai', ['sesi' => $sesi->id]),
                'semua' => route('presensi.semua-hadir', ['sesi' => $sesi->id]),
                'pakaian' => route('presensi.pakaian', ['sesi' => $sesi->id]),
            ],
            'status' => CatatPresensi::STATUS,
            'item' => $periksa ? collect(Pengaturan::itemPakaian($pengaturan))->map(fn ($nama, $kode) => ['kode' => $kode, 'nama' => $nama])->values() : [],
            'siswa' => $siswa->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama_siswa,
                'status' => $presensi->get($s->id)?->status,
                'izin' => $presensi->get($s->id)?->izin_id !== null,
                'menunggu' => $menunggu->has($s->id),
                'kurang' => $pakaian->get($s->id)?->pluck('item')->all() ?? [],
            ])->values(),
        ]]);
    }
}
