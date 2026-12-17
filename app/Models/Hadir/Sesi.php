<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Siakad\Guru;
use App\Models\Siakad\Mapel;
use App\Models\Siakad\Rombel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Sesi extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_sesi';

    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date', 'dimulai_pada' => 'datetime', 'presensi_pertama_pada' => 'datetime', 'presensi_terakhir_pada' => 'datetime', 'dikunci_pada' => 'datetime'];

    public function presensi()
    {
        return $this->hasMany(PresensiSiswa::class, 'sesi_id');
    }

    public function rombel()
    {
        return $this->belongsTo(Rombel::class);
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    public function guruTerjadwal()
    {
        return $this->belongsTo(Guru::class, 'guru_terjadwal_id');
    }

    public function guruPengganti()
    {
        return $this->belongsTo(Guru::class, 'guru_pengganti_id');
    }

    public function guruPengajar()
    {
        return $this->belongsTo(Guru::class, 'guru_pengajar_id');
    }

    public function waktuMulai(): Carbon
    {
        return $this->tanggal->copy()->setTimeFromTimeString($this->jam_mulai);
    }

    /** Jumlah jam pelajaran (JP) sesi ini; 1 bila jadwalnya tidak memakai jam ke-. */
    public function jp(): int
    {
        return $this->jam_ke_mulai && $this->jam_ke_selesai ? max(1, $this->jam_ke_selesai - $this->jam_ke_mulai + 1) : 1;
    }

    public function waktuSelesai(): Carbon
    {
        return $this->tanggal->copy()->setTimeFromTimeString($this->jam_selesai);
    }

    /** Kunci per sesi mengalahkan "Kunci sampai tanggal". */
    public function terkunci(): bool
    {
        return match ($this->kunci) {
            'dikunci' => true,
            'dibuka' => false,
            default => KunciPresensi::query()->whereDate('kunci_sampai', '>=', $this->tanggal->toDateString())->exists(),
        };
    }

    /** Menit ke-N masih termasuk: pada N=15, pukul 07:15 boleh dan 07:16 tidak. */
    public function dalamJendela(int $menit): bool
    {
        return now()->startOfMinute()->betweenIncluded($this->waktuMulai()->subMinutes($menit), $this->waktuMulai()->addMinutes($menit));
    }

    /** Guru yang berhak memulai tanpa alasan: pengganti yang ditunjuk admin, atau guru pada jadwal. */
    public function penanggungJawabId(): ?int
    {
        return $this->guru_pengganti_id ?? $this->guru_terjadwal_id;
    }

    /** @return array{0: string, 1: string} teks status dan warnanya */
    public function labelStatus(): array
    {
        return match (true) {
            $this->status === 'dimulai' && $this->cara_mulai === 'admin' => ['Dibuka admin', 'bg-violet-100 text-violet-800'],
            $this->status === 'dimulai' && $this->terlambat_menit > 0 => ["Terlambat {$this->terlambat_menit} menit", 'bg-orange-100 text-orange-800'],
            $this->status === 'dimulai' => ['Sudah mulai', 'bg-emerald-100 text-emerald-800'],
            $this->status === 'kosong' => ['Kosong', 'bg-red-100 text-red-800'],
            $this->status === 'guru_izin' => ['Guru izin', 'bg-sky-100 text-sky-800'],
            $this->status === 'libur' => ['Libur', 'bg-slate-100 text-slate-500'],
            default => ['Belum mulai', 'bg-slate-100 text-slate-700'],
        };
    }
}
