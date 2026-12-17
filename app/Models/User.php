<?php

namespace App\Models;

use App\Models\Concerns\HanyaBaca;
use App\Models\Siakad\Guru;
use App\Models\Siakad\OrangTua;
use App\Models\Siakad\Peran;
use App\Models\Siakad\Siswa;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Akun SIAKAD (hanya baca). Login dan logout dilakukan di SIAKAD. */
class User extends Authenticatable
{
    use HanyaBaca;

    /** Tampilan (area kerja) dan peran yang membukanya, urut prioritas. Bendahara tidak punya akses. */
    public const PANEL = [
        'admin' => [Peran::ADMIN],
        'kepsek' => [Peran::KEPSEK],
        'guru' => [Peran::GURU, Peran::WALI_KELAS],
        'siswa' => [Peran::SISWA],
        'ortu' => [Peran::ORANG_TUA],
    ];

    public const PANEL_NAMA = ['admin' => 'Admin', 'kepsek' => 'Kepala Sekolah', 'guru' => 'Guru', 'siswa' => 'Siswa', 'ortu' => 'Orang Tua'];

    protected $table = 'users';

    protected $hidden = ['password', 'cek_password', 'remember_token'];

    protected $casts = ['aktif' => 'boolean'];

    private ?array $kodePeranCache = null;

    public function peran()
    {
        return $this->belongsToMany(Peran::class, 'peran_user');
    }

    /** @return array<int, string> */
    public function kodePeran(): array
    {
        return $this->kodePeranCache ??= $this->peran()->pluck('kode')->all();
    }

    public function punyaPeran(string ...$kode): bool
    {
        return (bool) array_intersect($kode, $this->kodePeran());
    }

    /** @return array<int, string> */
    public function panelTersedia(): array
    {
        return array_keys(array_filter(self::PANEL, fn (array $peran) => $this->punyaPeran(...$peran)));
    }

    public function panelAktif(): ?string
    {
        $tersedia = $this->panelTersedia();
        $pilihan = session('hadir_panel');

        return in_array($pilihan, $tersedia, true) ? $pilihan : ($tersedia[0] ?? null);
    }

    public function guru()
    {
        return $this->hasOne(Guru::class);
    }

    public function siswa()
    {
        return $this->hasOne(Siswa::class);
    }

    public function orangTua()
    {
        return $this->hasOne(OrangTua::class);
    }
}
