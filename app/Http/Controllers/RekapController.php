<?php

namespace App\Http\Controllers;

use App\Models\Siakad\Guru;
use App\Models\Siakad\Jadwal;
use App\Models\Siakad\Mapel;
use App\Models\Siakad\Rombel;
use App\Models\Siakad\Semester;
use App\Models\User;
use App\Services\Rekap;
use App\Support\Ekspor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rekap guru, siswa, dan pakaian, beserta ekspornya. Rute berawalan "guru." selalu dibatasi pada
 * rombel yang diajar atau diwalikan, apa pun peran lain pengguna itu.
 */
class RekapController extends Controller
{
    public function __construct(private readonly Rekap $rekap) {}

    public function guru(Request $request): Response
    {
        [$dari, $sampai, $data] = $this->rentang($request);
        $daftar = $this->rekap->guru($dari, $sampai);

        if (isset($data['ekspor'])) {
            return Ekspor::unduh($data['ekspor'], 'Rekap Guru', $this->periode($dari, $sampai),
                ['Guru', 'JP terjadwal', 'JP mengajar', 'Terlambat (kali)', 'Terlambat (menit)', 'JP kosong', 'JP izin', 'JP menggantikan', 'Sesi belum diisi', 'Keterlaksanaan (%)'],
                $daftar->map(fn (array $g) => [$g['nama'], $g['terjadwal'], $g['mengajar'], $g['terlambat'], $g['menit'], $g['kosong'], $g['izin'], $g['menggantikan'], $g['belum_diisi'], $g['persen']])->all());
        }

        $rinci = isset($data['guru']) ? Guru::query()->findOrFail($data['guru']) : null;

        return response()->view('rekap.guru', [
            'dari' => $dari, 'sampai' => $sampai, 'daftar' => $daftar, 'rinci' => $rinci,
            'sesiRinci' => $rinci ? $this->rekap->sesiGuru($rinci->id, $dari, $sampai) : collect(),
        ]);
    }

    public function siswa(Request $request): Response
    {
        $diajar = $request->routeIs('guru.*') ? $this->rombelGuru($request->user()) : null;
        $halamanKelas = $request->routeIs('guru.siswa');
        [$dari, $sampai, $data] = $this->rentang($request, $halamanKelas ? Semester::query()->where('aktif', true)->value('mulai') : null);

        $pilihan = $this->pilihanRombel($diajar);
        $rombelId = isset($data['rombel']) ? (int) $data['rombel'] : null;
        abort_if($rombelId && ! $pilihan->contains('id', $rombelId), 403, 'Anda tidak memiliki akses ke rombel itu.');

        // "Siswa Kelas" selalu menampilkan satu rombel
        $rombelId ??= $halamanKelas ? $pilihan->first()?->id : null;
        $mapelId = isset($data['mapel']) ? (int) $data['mapel'] : null;
        $daftar = $this->rekap->siswa($dari, $sampai, $rombelId ? [$rombelId] : $diajar, $mapelId);

        if (isset($data['ekspor'])) {
            return Ekspor::unduh($data['ekspor'], 'Rekap Siswa', $this->periode($dari, $sampai),
                ['Siswa', 'Rombel', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Kehadiran (%)', 'Perlu perhatian'],
                $daftar->map(fn (array $s) => [$s['nama'], $s['rombel'], $s['hadir'], $s['terlambat'], $s['izin'], $s['sakit'], $s['alpa'], $s['persen'], $s['perhatian'] ? 'Ya' : ''])->all());
        }

        return response()->view('rekap.siswa', [
            'dari' => $dari, 'sampai' => $sampai, 'daftar' => $daftar, 'rombel' => $pilihan, 'rombelId' => $rombelId,
            'mapel' => Mapel::query()->orderBy('mapel_nama')->get(), 'mapelId' => $mapelId,
            'judul' => $halamanKelas ? 'Siswa Kelas' : 'Rekap Ketidakhadiran',
        ]);
    }

    public function pakaian(Request $request): Response
    {
        $wali = $request->routeIs('guru.*') ? Rombel::query()->where('wali_guru_id', $request->user()->guru?->id ?? 0)->pluck('id')->all() : null;
        abort_if($wali === [], 403, 'Rekap pakaian hanya untuk wali kelas.');
        [$dari, $sampai, $data] = $this->rentang($request);

        $pilihan = $this->pilihanRombel($wali);
        $rombelId = isset($data['rombel']) ? (int) $data['rombel'] : null;
        abort_if($rombelId && ! $pilihan->contains('id', $rombelId), 403, 'Anda tidak memiliki akses ke rombel itu.');
        $daftar = $this->rekap->pakaian($dari, $sampai, $rombelId ? [$rombelId] : $wali);

        if (isset($data['ekspor'])) {
            return Ekspor::unduh($data['ekspor'], 'Rekap Pakaian', $this->periode($dari, $sampai),
                ['Siswa', 'Rombel', 'Tidak lengkap (kali)', 'Item'],
                $daftar->map(fn (array $s) => [$s['nama'], $s['rombel'], $s['kali'], $s['item']])->all());
        }

        return response()->view('rekap.pakaian', ['dari' => $dari, 'sampai' => $sampai, 'daftar' => $daftar, 'rombel' => $pilihan, 'rombelId' => $rombelId]);
    }

    /** @return array{0: Carbon, 1: Carbon, 2: array<string, mixed>} */
    private function rentang(Request $request, mixed $dariBawaan = null): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'rombel' => ['nullable', 'integer'],
            'mapel' => ['nullable', 'integer'],
            'guru' => ['nullable', 'integer'],
            'ekspor' => ['nullable', Rule::in(['xlsx', 'pdf'])],
        ]);
        $sampai = Carbon::parse($data['sampai'] ?? today())->startOfDay();
        $dari = Carbon::parse($data['dari'] ?? $dariBawaan ?? $sampai->copy()->startOfMonth())->startOfDay();

        // rentang dibatasi satu tahun; urutan terbalik dibetulkan
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$dari->max($sampai->copy()->subYear()), $sampai, array_filter($data, fn ($v) => $v !== null)];
    }

    /** Rombel yang diajar (jadwal semester aktif) atau diwalikan. @return array<int, int> */
    private function rombelGuru(User $user): array
    {
        $guruId = $user->guru?->id ?? 0;
        $semester = Semester::query()->where('aktif', true)->value('id');

        return Jadwal::query()->where('guru_id', $guruId)->where('semester_id', $semester)->pluck('kelas_id')
            ->merge(Rombel::query()->where('wali_guru_id', $guruId)->pluck('id'))
            ->unique()->values()->all();
    }

    private function pilihanRombel(?array $batas): Collection
    {
        $tahun = Semester::query()->where('aktif', true)->value('tahun_ajaran_id');

        return Rombel::query()
            ->when($batas !== null, fn ($q) => $q->whereIn('id', $batas), fn ($q) => $q->where('tahun_ajaran_id', $tahun))
            ->get()->sortBy('nama_kelas', SORT_NATURAL)->values();
    }

    private function periode(Carbon $dari, Carbon $sampai): string
    {
        return $dari->translatedFormat('d F Y').' – '.$sampai->translatedFormat('d F Y');
    }
}
