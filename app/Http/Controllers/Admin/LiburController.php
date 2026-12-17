<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AturanDilanggar;
use App\Http\Controllers\Controller;
use App\Models\Hadir\HariLibur;
use App\Services\KelolaLibur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class LiburController extends Controller
{
    public function index(): View
    {
        return view('admin.libur', ['daftar' => HariLibur::query()->orderByDesc('tanggal_mulai')->limit(100)->get()]);
    }

    public function simpan(Request $request, KelolaLibur $kelola): RedirectResponse
    {
        $data = $request->validate([
            'mulai' => ['required', 'date_format:Y-m-d'],
            'selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai'],
            'keterangan' => ['required', 'string', 'max:150'],
        ]);
        [$mulai, $selesai] = [Carbon::parse($data['mulai']), Carbon::parse($data['selesai'])];
        if ($mulai->diffInDays($selesai) > 366) {
            throw new AturanDilanggar('Satu hari libur paling panjang satu tahun.');
        }
        $dimulai = $kelola->tambah($request->user(), $mulai, $selesai, $data['keterangan']);

        return redirect()->route('admin.libur')->with('pesan_sukses', 'Hari libur disimpan.'.($dimulai ? " {$dimulai} sesi yang sudah dimulai tidak diubah." : ''));
    }

    public function hapus(Request $request, HariLibur $libur, KelolaLibur $kelola): RedirectResponse
    {
        $kelola->hapus($request->user(), $libur);

        return redirect()->route('admin.libur')->with('pesan_sukses', 'Hari libur dihapus.');
    }
}
