<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SimpanPengaturan;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(Request $request): View
    {
        $pengaturan = Pengaturan::ambil();

        return view('admin.pengaturan', [
            'pengaturan' => $pengaturan,
            'item' => collect(Pengaturan::itemPakaian($pengaturan))->map(fn ($nama, $kode) => compact('kode', 'nama'))->values(),
            'ipSaya' => $request->ip(),
        ]);
    }

    public function simpan(Request $request, SimpanPengaturan $simpan): RedirectResponse
    {
        $data = $request->validate([
            'jendela_menit' => ['required', 'integer', 'min:1', 'max:120'],
            'batas_alpa' => ['required', 'integer', 'min:1', 'max:100'],
            'pakaian_aktif' => ['nullable', 'boolean'],
            'pakaian_di' => ['required', Rule::in(['jam_pertama', 'setiap_sesi'])],
            'item' => ['nullable', 'array', 'max:20'],
            'item.*.kode' => ['nullable', 'string', 'max:30'],
            'item.*.nama' => ['nullable', 'string', 'max:50'],
            'item_baru' => ['nullable', 'array', 'max:20'],
            'item_baru.*' => ['nullable', 'string', 'max:50'],
            'qr_aktif' => ['nullable', 'boolean'],
            'jaringan_aktif' => ['nullable', 'boolean'],
            'ip_sekolah' => ['nullable', 'string', 'max:1000'],
        ]);
        $simpan->jalankan($request->user(), $data);

        return redirect()->route('admin.pengaturan')->with('pesan_sukses', 'Pengaturan disimpan.');
    }
}
