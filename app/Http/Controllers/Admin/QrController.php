<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hadir\Log;
use App\Models\Hadir\QrRuang as Model;
use App\Models\Siakad\Rombel;
use App\Models\Siakad\Semester;
use App\Support\Pengaturan;
use App\Support\QrRuang;
use App\Support\SekolahSaatIni;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Cetak QR yang ditempel di tiap ruang kelas. */
class QrController extends Controller
{
    public function index(): View
    {
        return view('admin.qr', [
            'rombel' => $this->rombel(),
            'versi' => Model::query()->pluck('versi', 'rombel_id'),
            'aktif' => Pengaturan::ambil()->qr_aktif,
        ]);
    }

    public function cetak(Request $request): Response
    {
        $data = $request->validate(['rombel' => ['nullable', 'integer']]);
        $rombel = isset($data['rombel']) ? collect([Rombel::query()->findOrFail($data['rombel'])]) : $this->rombel();
        abort_if($rombel->isEmpty(), 404, 'Belum ada rombel pada tahun ajaran aktif.');

        $pembuat = new QRCode(new QROptions(['outputInterface' => QRGdImagePNG::class, 'outputBase64' => true, 'scale' => 12, 'eccLevel' => EccLevel::M]));

        return Pdf::loadView('pdf.qr', [
            'sekolah' => SekolahSaatIni::get(),
            'kartu' => $rombel->map(fn (Rombel $r) => ['nama' => $r->nama_kelas, 'gambar' => $pembuat->render(route('guru.qr', ['token' => QrRuang::token($r->id)]))]),
        ])->download('qr-ruang-'.today()->format('Ymd').'.pdf');
    }

    public function ganti(Request $request, int $rombel): RedirectResponse
    {
        $rombel = Rombel::query()->findOrFail($rombel);
        $qr = Model::query()->firstOrCreate(['rombel_id' => $rombel->id], ['versi' => 1]);
        $qr->increment('versi');
        Log::catat('qr.ganti', $qr, $request->user()->id, null, ['rombel_id' => $rombel->id, 'versi' => $qr->versi]);

        return back()->with('pesan_sukses', "QR {$rombel->nama_kelas} diganti. Cetak ulang dan tempel yang baru; QR lama tidak berlaku.");
    }

    private function rombel(): Collection
    {
        $tahun = Semester::query()->where('aktif', true)->value('tahun_ajaran_id');

        return Rombel::query()->where('tahun_ajaran_id', $tahun)->get()->sortBy('nama_kelas', SORT_NATURAL)->values();
    }
}
