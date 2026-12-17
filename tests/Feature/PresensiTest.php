<?php

use App\Models\Hadir\Sesi;
use App\Services\PembuatSesi;
use App\Support\SekolahSaatIni;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-14 06:00')); // Senin
    $this->sekolah = buatSekolah('smpn1');
    $this->guru = buatGuru($this->sekolah, 'Bu Sari');
    $jadwal = buatJadwal($this->sekolah, $this->guru['id']);
    $this->jadwal = DB::table('jadwal')->find($jadwal);
    $tahun = DB::table('tahun_ajaran')->value('id');
    $this->siswa = collect(['Ani', 'Budi', 'Cici'])->map(fn ($nama) => buatSiswa($this->sekolah, $this->jadwal->kelas_id, $nama, $tahun)['id']);

    test()->travelTo(Carbon::parse('2026-12-14 07:00'));
});

function sesiKe(int $jadwalId): int
{
    return SekolahSaatIni::jalankanUntuk(test()->sekolah, function () use ($jadwalId) {
        app(PembuatSesi::class)->untukTanggal(today());

        return Sesi::where('jadwal_id', $jadwalId)->value('id');
    });
}

/** Mulai kelas sebagai guru dan kembalikan id sesinya. */
function kelasDimulai(?int $jadwalId = null): int
{
    $id = sesiKe($jadwalId ?? test()->jadwal->id);
    masukSebagai(test()->guru['user'])->post("/smpn1/guru/sesi/{$id}/mulai");

    return $id;
}

function tandai(int $sesi, int $siswa, string $status, $user = null)
{
    return masukSebagai($user ?? test()->guru['user'])->postJson("/smpn1/presensi/{$sesi}/tandai", ['siswa_id' => $siswa, 'status' => $status]);
}

function pakaian(int $sesi, int $siswa, string $item, bool $tidak = true)
{
    return masukSebagai(test()->guru['user'])->postJson("/smpn1/presensi/{$sesi}/pakaian", ['siswa_id' => $siswa, 'item' => $item, 'tidak_lengkap' => $tidak]);
}

function status(int $sesi): array
{
    return DB::table('hadir_siswa')->where('sesi_id', $sesi)->orderBy('siswa_id')->pluck('status', 'siswa_id')->all();
}

function aturPengaturan(array $data): void
{
    DB::table('hadir_pengaturan')->insert(['sekolah_id' => test()->sekolah->id] + $data);
}

test('siswa awalnya belum dicek; satu ketukan tersimpan dan request ganda tidak menambah data', function () {
    $sesi = kelasDimulai();
    expect(status($sesi))->toBe([]);

    tandai($sesi, $this->siswa[0], 'hadir')->assertOk();
    tandai($sesi, $this->siswa[0], 'hadir')->assertOk();

    expect(status($sesi))->toBe([$this->siswa[0] => 'hadir'])
        ->and(DB::table('hadir_log')->where('aksi', 'like', 'presensi.%')->count())->toBe(0);
});

test('perubahan setelah penandaan pertama tercatat di log', function () {
    $sesi = kelasDimulai();
    tandai($sesi, $this->siswa[0], 'hadir');
    tandai($sesi, $this->siswa[0], 'alpa');

    $log = DB::table('hadir_log')->where('aksi', 'presensi.ubah')->get();
    expect($log)->toHaveCount(1)
        ->and(json_decode($log[0]->sebelum)->status)->toBe('hadir')
        ->and(json_decode($log[0]->sesudah)->status)->toBe('alpa')
        ->and($log[0]->sesi_id)->toBe($sesi);
});

test('semua hadir hanya mengisi yang belum dicek', function () {
    $sesi = kelasDimulai();
    tandai($sesi, $this->siswa[1], 'sakit');
    $semua = fn () => masukSebagai($this->guru['user'])->postJson("/smpn1/presensi/{$sesi}/semua-hadir");

    $semua()->assertOk()->assertJsonCount(2, 'ditandai');
    $semua()->assertOk()->assertJsonCount(0, 'ditandai');

    expect(status($sesi))->toBe([$this->siswa[0] => 'hadir', $this->siswa[1] => 'sakit', $this->siswa[2] => 'hadir']);
});

test('siswa di luar rombel, siswa tidak aktif, dan status asing ditolak', function () {
    $sesi = kelasDimulai();
    $lain = buatSiswa($this->sekolah)['id'];
    DB::table('siswa')->where('id', $this->siswa[2])->update(['status' => 'mutasi_keluar']);

    tandai($sesi, $lain, 'hadir')->assertStatus(422);
    tandai($sesi, $this->siswa[2], 'hadir')->assertStatus(422);
    tandai($sesi, $this->siswa[0], 'bolos')->assertStatus(422);
    expect(status($sesi))->toBe([]);
});

test('hanya guru pengajar dan admin yang bisa mengisi', function () {
    $sesi = kelasDimulai();
    $admin = buatUser($this->sekolah, ['admin']);

    tandai($sesi, $this->siswa[0], 'hadir', buatGuru($this->sekolah, 'Pak Budi')['user'])->assertStatus(422);
    tandai($sesi, $this->siswa[0], 'hadir', buatUser($this->sekolah, ['kepsek']))->assertForbidden();
    tandai($sesi, $this->siswa[0], 'hadir', buatUser($this->sekolah, ['siswa']))->assertForbidden();
    tandai($sesi, $this->siswa[0], 'izin', $admin)->assertOk();

    $this->assertDatabaseHas('hadir_log', ['aksi' => 'presensi.koreksi', 'sesi_id' => $sesi, 'user_id' => $admin->id]);
});

test('kelas yang belum dimulai dan sesi sekolah lain tidak bisa diisi', function () {
    tandai(sesiKe($this->jadwal->id), $this->siswa[0], 'hadir')->assertStatus(422);

    $b = buatSekolah('smpn2');
    $sesi = kelasDimulai();
    masukSebagai(buatUser($b, ['admin']))->postJson("/smpn2/presensi/{$sesi}/tandai", ['siswa_id' => $this->siswa[0], 'status' => 'hadir'])->assertNotFound();
});

test('sesi terkunci menolak guru tetapi admin masih bisa koreksi', function (string $cara) {
    $sesi = kelasDimulai();
    $cara === 'sesi'
        ? DB::table('hadir_sesi')->where('id', $sesi)->update(['kunci' => 'dikunci'])
        : DB::table('hadir_kunci')->insert(['sekolah_id' => $this->sekolah->id, 'kunci_sampai' => '2026-12-14', 'diubah_oleh' => 1]);

    tandai($sesi, $this->siswa[0], 'hadir')->assertStatus(422)->assertJson(['message' => 'Presensi sudah dikunci admin.']);
    tandai($sesi, $this->siswa[0], 'hadir', buatUser($this->sekolah, ['admin']))->assertOk();
})->with(['sesi', 'tanggal']);

test('kunci yang dibuka per sesi mengalahkan kunci tanggal', function () {
    $sesi = kelasDimulai();
    DB::table('hadir_kunci')->insert(['sekolah_id' => $this->sekolah->id, 'kunci_sampai' => '2026-12-31', 'diubah_oleh' => 1]);
    DB::table('hadir_sesi')->where('id', $sesi)->update(['kunci' => 'dibuka']);

    tandai($sesi, $this->siswa[0], 'hadir')->assertOk();
});

test('izin yang disetujui terisi otomatis saat kelas dimulai, dan belum dihitung sebagai dicek guru', function () {
    $izin = fn (int $siswa, string $status) => DB::table('hadir_izin_siswa')->insertGetId([
        'sekolah_id' => $this->sekolah->id, 'siswa_id' => $siswa, 'diajukan_oleh' => 1, 'jenis' => 'sakit',
        'mulai' => '2026-12-14', 'selesai' => '2026-12-15', 'keterangan' => 'Demam', 'status' => $status,
    ]);
    $disetujui = $izin($this->siswa[0], 'disetujui');
    $izin($this->siswa[1], 'diajukan');

    $sesi = kelasDimulai();

    expect(status($sesi))->toBe([$this->siswa[0] => 'sakit'])
        ->and(DB::table('hadir_siswa')->value('izin_id'))->toBe($disetujui)
        ->and(DB::table('hadir_sesi')->value('presensi_pertama_pada'))->toBeNull();
    masukSebagai($this->guru['user'])->get("/smpn1/guru/sesi/{$sesi}")->assertOk()->assertViewHas('data', fn ($d) => $d['siswa'][0]['izin'] === true && $d['siswa'][1]['menunggu'] === true);

    tandai($sesi, $this->siswa[0], 'hadir')->assertOk(); // guru tetap bisa mengubah
    expect(status($sesi)[$this->siswa[0]])->toBe('hadir');
});

test('tanda presensi belum diisi dan belum lengkap muncul setelah jam selesai', function () {
    $sesi = kelasDimulai();
    $lihat = fn () => masukSebagai($this->guru['user'])->get('/smpn1/guru/jadwal');

    $lihat()->assertDontSee('Presensi belum diisi');
    $this->travelTo(Carbon::parse('2026-12-14 08:30'));
    $lihat()->assertSee('Presensi belum diisi');

    tandai($sesi, $this->siswa[0], 'hadir');
    $lihat()->assertDontSee('Presensi belum diisi')->assertSee('Belum lengkap: 2 siswa');
});

test('pakaian: hanya item tidak lengkap yang tersimpan, dan hilang bila siswa tidak di kelas', function () {
    aturPengaturan(['pakaian_aktif' => true]);
    $sesi = kelasDimulai();
    pakaian($sesi, $this->siswa[0], 'dasi')->assertStatus(422); // belum dicek
    tandai($sesi, $this->siswa[0], 'terlambat');

    pakaian($sesi, $this->siswa[0], 'dasi')->assertOk();
    pakaian($sesi, $this->siswa[0], 'dasi')->assertOk();
    pakaian($sesi, $this->siswa[0], 'sabuk')->assertOk();
    pakaian($sesi, $this->siswa[0], 'sabuk', false)->assertOk();
    pakaian($sesi, $this->siswa[0], 'topi')->assertStatus(422);
    expect(DB::table('hadir_pakaian')->pluck('item')->all())->toBe(['dasi']);

    tandai($sesi, $this->siswa[0], 'alpa');
    expect(DB::table('hadir_pakaian')->count())->toBe(0);
});

test('pakaian mode jam pertama hanya diminta di sesi pertama', function () {
    aturPengaturan(['pakaian_aktif' => true]);
    $kedua = buatJadwal($this->sekolah, $this->guru['id'], ['kelas_id' => $this->jadwal->kelas_id, 'jam_mulai' => '09:00', 'jam_selesai' => '10:00']);
    $pertama = kelasDimulai();
    $this->travelTo(Carbon::parse('2026-12-14 09:00'));
    $sesiKedua = kelasDimulai($kedua);
    $item = fn (int $id) => masukSebagai($this->guru['user'])->get("/smpn1/guru/sesi/{$id}")->viewData('data')['item'];

    expect($item($pertama))->toHaveCount(6)->and($item($sesiKedua))->toHaveCount(0);
    tandai($sesiKedua, $this->siswa[0], 'hadir');
    pakaian($sesiKedua, $this->siswa[0], 'dasi')->assertStatus(422);

    DB::table('hadir_pengaturan')->update(['pakaian_di' => 'setiap_sesi']);
    expect($item($sesiKedua))->toHaveCount(6);
});

test('fitur pakaian nonaktif menyembunyikan pakaian', function () {
    $sesi = kelasDimulai();
    tandai($sesi, $this->siswa[0], 'hadir');

    expect(masukSebagai($this->guru['user'])->get("/smpn1/guru/sesi/{$sesi}")->viewData('data')['item'])->toBe([]);
    pakaian($sesi, $this->siswa[0], 'dasi')->assertStatus(422);
});

test('jumlah query layar presensi tidak bertambah mengikuti jumlah siswa', function () {
    aturPengaturan(['pakaian_aktif' => true]);
    $sesi = kelasDimulai();
    $hitung = function () use ($sesi) {
        DB::enableQueryLog();
        DB::flushQueryLog();
        masukSebagai($this->guru['user']->fresh())->get("/smpn1/guru/sesi/{$sesi}")->assertOk();

        return count(DB::getQueryLog());
    };
    $awal = $hitung();
    $tahun = DB::table('tahun_ajaran')->value('id');
    foreach (range(1, 10) as $i) {
        buatSiswa($this->sekolah, $this->jadwal->kelas_id, "Siswa {$i}", $tahun);
    }

    expect($hitung())->toBe($awal);
});
