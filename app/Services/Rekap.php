<?php

namespace App\Services;

use App\Models\Hadir\Pakaian;
use App\Models\Hadir\PresensiSiswa;
use App\Models\Hadir\Sesi;
use App\Models\Siakad\Guru;
use App\Models\Siakad\RombelSiswa;
use App\Models\Siakad\Siswa;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Rekap rentang tanggal. Jumlah query tetap, tidak bergantung pada banyaknya guru atau siswa. */
class Rekap
{
    /**
     * Rekap per guru. "Terjadwal", "izin", "kosong", dan keterlaksanaan dihitung atas jadwal miliknya;
     * "mengajar", "terlambat", dan "belum diisi" atas sesi yang benar-benar ia ajar.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function guru(Carbon $dari, Carbon $sampai): Collection
    {
        // sesi yang belum terjadi dan sesi libur tidak dihitung
        $sesi = $this->sesi($dari, $sampai)->whereNotIn('status', ['terjadwal', 'libur'])->get();
        $milik = $sesi->groupBy('guru_terjadwal_id');
        $diajar = $sesi->whereNotNull('guru_pengajar_id')->groupBy('guru_pengajar_id');
        $jp = fn (Collection $s) => $s->sum(fn (Sesi $x) => $x->jp());

        return Guru::query()->whereIn('id', $milik->keys()->merge($diajar->keys())->filter()->unique())
            ->orderBy('nama_guru')->get()
            ->map(function (Guru $g) use ($milik, $diajar, $jp) {
                $jadwal = $milik->get($g->id, collect());
                $ajar = $diajar->get($g->id, collect());
                $terlambat = $ajar->where('terlambat_menit', '>', 0);
                $terjadwal = $jp($jadwal);
                $sendiri = $jp($jadwal->where('guru_pengajar_id', $g->id));

                return [
                    'id' => $g->id,
                    'nama' => $g->nama_guru,
                    'terjadwal' => $terjadwal,
                    'mengajar' => $jp($ajar),
                    'terlambat' => $terlambat->count(),
                    'menit' => (int) $terlambat->sum('terlambat_menit'),
                    'kosong' => $jp($jadwal->where('status', 'kosong')),
                    'izin' => $jp($jadwal->where('status', 'guru_izin')),
                    'menggantikan' => $jp($ajar->filter(fn (Sesi $s) => $s->guru_terjadwal_id !== $g->id)),
                    'belum_diisi' => $ajar->filter(fn (Sesi $s) => $s->presensi_pertama_pada === null && now()->gt($s->waktuSelesai()))->count(),
                    'persen' => $terjadwal ? round($sendiri * 100 / $terjadwal, 1) : null,
                ];
            });
    }

    /** Sesi milik atau diajar seorang guru, untuk rincian rekap. */
    public function sesiGuru(int $guruId, Carbon $dari, Carbon $sampai): Collection
    {
        return $this->sesi($dari, $sampai)->whereNotIn('status', ['terjadwal', 'libur'])
            ->where(fn ($q) => $q->where('guru_terjadwal_id', $guruId)->orWhere('guru_pengajar_id', $guruId))
            ->with(['rombel', 'mapel'])->orderBy('tanggal')->orderBy('jam_mulai')->get();
    }

    /**
     * Rekap kehadiran per siswa. Persentase = jam hadir/terlambat dibagi jam yang dicek guru;
     * yang belum dicek tidak dihitung hadir maupun alpa.
     *
     * @param  array<int, int>|null  $rombelIds  null = semua rombel
     * @return Collection<int, array<string, mixed>>
     */
    public function siswa(Carbon $dari, Carbon $sampai, ?array $rombelIds = null, ?int $mapelId = null, ?int $siswaId = null): Collection
    {
        $sesi = $this->saring($this->sesi($dari, $sampai), $rombelIds, $mapelId)->select('id');

        $hitung = PresensiSiswa::query()->whereIn('sesi_id', $sesi)->when($siswaId, fn ($q) => $q->where('siswa_id', $siswaId))
            ->selectRaw('siswa_id, status, count(*) as jumlah')->groupBy('siswa_id', 'status')->get()->groupBy('siswa_id');
        $batas = Pengaturan::ambil()->batas_alpa;

        return $this->daftarSiswa($hitung->keys(), $rombelIds, $siswaId)->map(function (Siswa $s) use ($hitung, $batas) {
            $n = $hitung->get($s->id, collect())->pluck('jumlah', 'status')->map(fn ($j) => (int) $j);
            $dicek = $n->sum();

            return [
                'id' => $s->id,
                'nama' => $s->nama_siswa,
                'rombel' => $s->rombel?->nama_kelas,
                'hadir' => $n->get('hadir', 0),
                'terlambat' => $n->get('terlambat', 0),
                'izin' => $n->get('izin', 0),
                'sakit' => $n->get('sakit', 0),
                'alpa' => $n->get('alpa', 0),
                'dicek' => $dicek,
                'persen' => $dicek ? round(($n->get('hadir', 0) + $n->get('terlambat', 0)) * 100 / $dicek, 1) : null,
                'perhatian' => $batas > 0 && $n->get('alpa', 0) >= $batas,
            ];
        });
    }

    /**
     * Siswa dengan pakaian tidak lengkap: berapa kali (sesi) dan item apa.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function pakaian(Carbon $dari, Carbon $sampai, ?array $rombelIds = null, ?int $siswaId = null): Collection
    {
        $baris = Pakaian::query()->whereIn('sesi_id', $this->saring($this->sesi($dari, $sampai), $rombelIds)->select('id'))
            ->when($siswaId, fn ($q) => $q->where('siswa_id', $siswaId))
            ->get(['siswa_id', 'sesi_id', 'item'])->groupBy('siswa_id');
        $nama = Pengaturan::namaItem(Pengaturan::ambil());

        return Siswa::query()->with('rombel')->whereIn('id', $baris->keys())->get()
            ->map(fn (Siswa $s) => [
                'id' => $s->id,
                'nama' => $s->nama_siswa,
                'rombel' => $s->rombel?->nama_kelas,
                'kali' => $baris[$s->id]->pluck('sesi_id')->unique()->count(),
                'item' => $baris[$s->id]->countBy('item')->sortDesc()->map(fn ($j, $kode) => ($nama[$kode] ?? $kode)." ({$j})")->implode(', '),
            ])
            ->sortBy([['kali', 'desc'], ['nama', 'asc']])->values();
    }

    private function sesi(Carbon $dari, Carbon $sampai): Builder
    {
        return Sesi::query()->whereDate('tanggal', '>=', $dari->toDateString())->whereDate('tanggal', '<=', $sampai->toDateString());
    }

    private function saring(Builder $sesi, ?array $rombelIds, ?int $mapelId = null): Builder
    {
        return $sesi->when($rombelIds !== null, fn ($q) => $q->whereIn('rombel_id', $rombelIds))
            ->when($mapelId, fn ($q) => $q->where('mapel_id', $mapelId));
    }

    /** Siswa yang punya data, ditambah anggota rombel yang dipilih (supaya yang belum pernah dicek tetap terlihat). */
    private function daftarSiswa(Collection $punyaData, ?array $rombelIds, ?int $siswaId): Collection
    {
        return Siswa::query()->with('rombel')
            ->where(fn ($q) => $q->whereIn('id', $punyaData)->when($rombelIds !== null && ! $siswaId, fn ($w) => $w->orWhere(
                fn ($x) => $x->aktif()->whereIn('id', RombelSiswa::query()->whereIn('rombel_id', $rombelIds)->select('siswa_id')))))
            ->orderBy('nama_siswa')->orderBy('id')->get();
    }
}
