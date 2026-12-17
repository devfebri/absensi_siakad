<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hadir\Log;
use App\Models\Hadir\Sesi;
use App\Models\User;
use App\Services\KelolaKunci;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KunciController extends Controller
{
    public function index(Request $request, KelolaKunci $kelola): View
    {
        $request->validate(['sampai' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $calon = $request->query('sampai') ? Carbon::parse($request->query('sampai')) : null;
        $riwayat = Log::query()->where('aksi', 'like', 'kunci.%')->latest('id')->limit(20)->get();

        return view('admin.kunci', [
            'sampai' => $kelola->sampai(),
            'calon' => $calon,
            'belumDiisi' => $calon ? $kelola->belumDiisi($calon) : null,
            'riwayat' => $riwayat,
            'nama' => User::query()->whereIn('id', $riwayat->pluck('user_id'))->pluck('name', 'id'),
        ]);
    }

    public function simpan(Request $request, KelolaKunci $kelola): RedirectResponse
    {
        $data = $request->validate(['sampai' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'], 'alasan' => ['nullable', 'string', 'max:255']]);
        $sampai = empty($data['sampai']) ? null : Carbon::parse($data['sampai']);
        $kelola->aturSampai($request->user(), $sampai, $data['alasan'] ?? null);

        return redirect()->route('admin.kunci')->with('pesan_sukses', $sampai ? 'Presensi sampai '.$sampai->translatedFormat('d F Y').' dikunci.' : 'Kunci tanggal dihapus.');
    }

    public function sesi(Request $request, Sesi $sesi, KelolaKunci $kelola): RedirectResponse
    {
        $data = $request->validate(['aksi' => ['required', Rule::in(['kunci', 'buka'])], 'alasan' => ['nullable', 'string', 'max:255']]);
        $kelola->sesi($sesi, $request->user(), $data['aksi'] === 'kunci', $data['alasan'] ?? null);

        return back()->with('pesan_sukses', $data['aksi'] === 'kunci' ? 'Sesi dikunci.' : 'Kunci sesi dibuka.');
    }
}
