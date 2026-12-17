<?php

use App\Models\Siakad\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/** Sisipkan baris tabel tiruan SIAKAD (model aslinya hanya-baca). */
function sisip(string $tabel, array $data): int
{
    return DB::table($tabel)->insertGetId($data);
}

/** Sekolah aktif berlangganan paket dengan modul absensi, kecuali diatur lain. */
function buatSekolah(string $kode = 'smpn1', array $data = [], array $modul = ['absensi'], ?string $berakhir = null): Sekolah
{
    $id = sisip('sekolah', array_merge(['nama' => 'Sekolah '.$kode, 'subdomain' => $kode], $data));

    if ($berakhir !== 'tanpa') {
        $paket = sisip('paket', ['kode' => 'p'.$id, 'nama' => 'Paket']);
        foreach ($modul as $m) {
            $modulId = DB::table('modul')->where('kode', $m)->value('id') ?? sisip('modul', ['kode' => $m, 'nama' => $m]);
            DB::table('paket_modul')->insert(['paket_id' => $paket, 'modul_id' => $modulId]);
        }
        sisip('langganan', ['sekolah_id' => $id, 'paket_id' => $paket, 'mulai' => today()->subYear(), 'berakhir' => $berakhir ?? today()->addYear()]);
    }

    return Sekolah::findOrFail($id);
}

function buatUser(Sekolah $sekolah, array $peran, array $data = []): User
{
    $id = sisip('users', array_merge(['sekolah_id' => $sekolah->id, 'name' => 'Pengguna '.implode(' ', $peran), 'password' => 'x'], $data));
    foreach ($peran as $kode) {
        sisip('peran_user', ['user_id' => $id, 'peran_id' => DB::table('peran')->where('kode', $kode)->value('id')]);
    }

    return User::findOrFail($id);
}

/** @return array{id: int, user: User} */
function buatGuru(Sekolah $sekolah, string $nama = 'Guru', array $peran = ['guru']): array
{
    $user = buatUser($sekolah, $peran, ['name' => $nama]);

    return ['id' => sisip('guru', ['sekolah_id' => $sekolah->id, 'user_id' => $user->id, 'nama_guru' => $nama]), 'user' => $user];
}

/** @return array{id: int, user: User} */
function buatSiswa(Sekolah $sekolah, ?int $rombelId = null, string $nama = 'Siswa', ?int $tahunAjaranId = null): array
{
    $user = buatUser($sekolah, ['siswa'], ['name' => $nama]);
    $id = sisip('siswa', ['sekolah_id' => $sekolah->id, 'user_id' => $user->id, 'kelas_id' => $rombelId, 'nama_siswa' => $nama]);
    if ($rombelId && $tahunAjaranId) {
        sisip('rombel_siswa', ['sekolah_id' => $sekolah->id, 'rombel_id' => $rombelId, 'siswa_id' => $id, 'tahun_ajaran_id' => $tahunAjaranId]);
    }

    return ['id' => $id, 'user' => $user];
}

/** Buat jadwal beserta semester, rombel, dan mapelnya. Bawaan: hari ini, 07:00-08:20. */
function buatJadwal(Sekolah $sekolah, int $guruId, array $data = []): int
{
    $s = ['sekolah_id' => $sekolah->id];
    $tahun = DB::table('tahun_ajaran')->where($s)->value('id') ?? sisip('tahun_ajaran', $s + ['nama' => '2026/2027', 'mulai' => today()->subMonths(5), 'selesai' => today()->addMonths(7)]);
    $semester = DB::table('semester')->where($s)->value('id') ?? sisip('semester', $s + ['tahun_ajaran_id' => $tahun, 'jenis' => 'Ganjil', 'mulai' => today()->subMonths(5), 'selesai' => today()->addMonth(), 'aktif' => true]);

    return sisip('jadwal', array_merge($s + [
        'kelas_id' => $data['kelas_id'] ?? sisip('rombel', $s + ['nama_kelas' => 'VII A', 'tahun_ajaran_id' => $tahun]),
        'mapel_id' => $data['mapel_id'] ?? sisip('mapel', $s + ['mapel_nama' => 'Matematika']),
        'guru_id' => $guruId, 'semester_id' => $semester, 'hari' => today()->dayOfWeekIso, 'jam_mulai' => '07:00', 'jam_selesai' => '08:20',
    ], $data));
}

function masukSebagai(User $user): TestCase
{
    return test()->actingAs($user);
}
