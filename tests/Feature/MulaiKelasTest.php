<?php

use App\Models\Hadir\Sesi;
use App\Services\PembuatSesi;
use App\Support\QrRuang;
use App\Support\SekolahSaatIni;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-14 06:00')); // Senin
    $this->sekolah = buatSekolah('smpn1');
    $this->guru = buatGuru($this->sekolah, 'Bu Sari');
    $this->jadwal = buatJadwal($this->sekolah, $this->guru['id']); // 07:00-08:20
});

/** Buat sesi hari ini lalu kembalikan sesi untuk jadwal tersebut. */
function sesiHariIni(int $jadwalId): Sesi
{
    return SekolahSaatIni::jalankanUntuk(test()->sekolah, function () use ($jadwalId) {
        app(PembuatSesi::class)->untukTanggal(today());

        return Sesi::where('jadwal_id', $jadwalId)->firstOrFail();
    });
}

function baris(int $sesiId): object
{
    return DB::table('hadir_sesi')->find($sesiId);
}

function jam(string $waktu): void
{
    test()->travelTo(Carbon::parse('2026-12-14 '.$waktu));
}

function mulai($user, int $sesiId, array $data = [])
{
    return masukSebagai($user)->from('/smpn1/guru/jadwal')->post("/smpn1/guru/sesi/{$sesiId}/mulai", $data);
}

test('jendela mulai kelas', function (string $waktu, bool $boleh, int $terlambat) {
    $sesi = sesiHariIni($this->jadwal);
    jam($waktu);

    mulai($this->guru['user'], $sesi->id);

    expect(baris($sesi->id)->status)->toBe($boleh ? 'dimulai' : 'terjadwal');
    if ($boleh) {
        expect(baris($sesi->id)->terlambat_menit)->toBe($terlambat)->and(baris($sesi->id)->cara_mulai)->toBe('tombol');
    }
})->with([
    '16 menit sebelum' => ['06:44', false, 0],
    '15 menit sebelum' => ['06:45', true, 0],
    '10 menit sesudah' => ['07:10', true, 10],
    '15 menit sesudah' => ['07:15', true, 15],
    '16 menit sesudah' => ['07:16', false, 0],
]);

test('scheduler menandai sesi kosong dan aman diulang', function () {
    jam('07:15');
    $this->artisan('hadir:perbarui-sesi')->assertSuccessful();
    expect(DB::table('hadir_sesi')->value('status'))->toBe('terjadwal');

    jam('07:16');
    $this->artisan('hadir:perbarui-sesi')->assertSuccessful();
    $this->artisan('hadir:perbarui-sesi')->assertSuccessful();

    expect(DB::table('hadir_sesi')->count())->toBe(1)->and(DB::table('hadir_sesi')->value('status'))->toBe('kosong');
});

test('admin membukakan sesi kosong wajib dengan alasan', function () {
    $sesi = sesiHariIni($this->jadwal);
    jam('09:00');
    $admin = buatUser($this->sekolah, ['admin']);
    $this->artisan('hadir:perbarui-sesi');

    masukSebagai($admin)->post("/smpn1/admin/sesi/{$sesi->id}/bukakan", ['alasan' => ''])->assertSessionHasErrors('alasan');
    expect(baris($sesi->id)->status)->toBe('kosong');

    masukSebagai($admin)->post("/smpn1/admin/sesi/{$sesi->id}/bukakan", ['alasan' => 'Rapat dinas']);
    expect(baris($sesi->id))->status->toBe('dimulai')->cara_mulai->toBe('admin')->alasan_admin->toBe('Rapat dinas')->guru_pengajar_id->toBe($this->guru['id']);
    $this->assertDatabaseHas('hadir_log', ['aksi' => 'sesi.bukakan', 'sesi_id' => $sesi->id, 'alasan' => 'Rapat dinas']);
});

test('guru lain harus memberi alasan untuk menggantikan', function () {
    $lain = buatGuru($this->sekolah, 'Pak Budi');
    $sesi = sesiHariIni($this->jadwal);
    jam('07:00');

    mulai($lain['user'], $sesi->id)->assertSessionHas('pesan_galat');
    expect(baris($sesi->id)->status)->toBe('terjadwal');

    mulai($lain['user'], $sesi->id, ['alasan' => 'Bu Sari sakit']);
    expect(baris($sesi->id))->guru_pengajar_id->toBe($lain['id'])->guru_terjadwal_id->toBe($this->guru['id'])->alasan_pengganti->toBe('Bu Sari sakit');

    mulai($this->guru['user'], $sesi->id)->assertSessionHas('pesan_galat', 'Kelas ini sudah dimulai oleh guru lain.');
});

test('pengganti yang ditunjuk admin tidak perlu alasan', function () {
    $lain = buatGuru($this->sekolah, 'Pak Budi');
    $sesi = sesiHariIni($this->jadwal);
    masukSebagai(buatUser($this->sekolah, ['admin']))->post("/smpn1/admin/sesi/{$sesi->id}/pengganti", ['guru_id' => $lain['id']]);
    jam('07:00');

    mulai($lain['user'], $sesi->id);

    expect(baris($sesi->id)->guru_pengajar_id)->toBe($lain['id']);
});

test('siswa, orang tua, dan kepala sekolah tidak bisa mulai kelas', function (string $peran) {
    $sesi = sesiHariIni($this->jadwal);
    jam('07:00');

    mulai(buatUser($this->sekolah, [$peran]), $sesi->id)->assertForbidden();
    expect(baris($sesi->id)->status)->toBe('terjadwal');
})->with(['siswa', 'orang_tua', 'kepsek']);

test('sesi sekolah lain tidak bisa dimulai lewat id', function () {
    $sesi = sesiHariIni($this->jadwal);
    $b = buatSekolah('smpn2');
    jam('07:00');

    masukSebagai(buatGuru($b)['user'])->post("/smpn2/guru/sesi/{$sesi->id}/mulai", ['alasan' => 'x'])->assertNotFound();
});

test('QR ruang aktif menolak tanpa QR dan QR versi lama', function () {
    DB::table('hadir_pengaturan')->insert(['sekolah_id' => $this->sekolah->id, 'qr_aktif' => true]);
    $sesi = sesiHariIni($this->jadwal);
    $token = fn (int $versi) => SekolahSaatIni::jalankanUntuk($this->sekolah, fn () => QrRuang::token($sesi->rombel_id, $versi));
    DB::table('hadir_qr_ruang')->insert(['sekolah_id' => $this->sekolah->id, 'rombel_id' => $sesi->rombel_id, 'versi' => 2]);
    jam('07:00');

    mulai($this->guru['user'], $sesi->id)->assertSessionHas('pesan_galat');
    mulai($this->guru['user'], $sesi->id, ['qr' => $token(1)])->assertSessionHas('pesan_galat');
    expect(baris($sesi->id)->status)->toBe('terjadwal');

    mulai($this->guru['user'], $sesi->id, ['qr' => 'http://hadir.ruangsekolah.test/smpn1/guru/qr/'.$token(2)]);
    expect(baris($sesi->id))->status->toBe('dimulai')->cara_mulai->toBe('qr_ruang');
});

test('jaringan sekolah aktif menolak IP luar', function () {
    DB::table('hadir_pengaturan')->insert(['sekolah_id' => $this->sekolah->id, 'jaringan_aktif' => true, 'ip_sekolah' => json_encode(['36.80.1.0/24'])]);
    $sesi = sesiHariIni($this->jadwal);
    jam('07:00');

    $this->withServerVariables(['REMOTE_ADDR' => '114.5.5.5']);
    mulai($this->guru['user'], $sesi->id)->assertSessionHas('pesan_galat');
    // header dari klien tidak dipercaya tanpa proxy yang didaftarkan
    masukSebagai($this->guru['user'])->withHeader('X-Forwarded-For', '36.80.1.7')->post("/smpn1/guru/sesi/{$sesi->id}/mulai");
    expect(baris($sesi->id)->status)->toBe('terjadwal');
    masukSebagai($this->guru['user'])->get('/smpn1')->assertSee('Di luar jaringan sekolah');

    $this->withServerVariables(['REMOTE_ADDR' => '36.80.1.7']);
    mulai($this->guru['user'], $sesi->id);
    expect(baris($sesi->id)->status)->toBe('dimulai');
});

test('izin guru yang disetujui menghasilkan guru_izin, juga untuk sesi yang terlanjur kosong', function () {
    $kepsek = buatUser($this->sekolah, ['kepsek']);
    $sore = buatJadwal($this->sekolah, $this->guru['id'], ['jam_mulai' => '13:00', 'jam_selesai' => '14:00']);
    jam('07:30');
    $pagi = sesiHariIni($this->jadwal);
    expect(baris($pagi->id)->status)->toBe('kosong');

    masukSebagai($this->guru['user'])->post('/smpn1/guru/izin', ['jenis' => 'sakit', 'mulai' => '2026-12-14', 'selesai' => '2026-12-14', 'jam_mulai' => '07:00', 'jam_selesai' => '09:00', 'alasan' => 'Demam']);
    $izin = DB::table('hadir_izin_guru')->value('id');
    masukSebagai($kepsek)->post("/smpn1/izin-guru/{$izin}/putuskan", ['keputusan' => 'setuju']);

    expect(baris($pagi->id)->status)->toBe('guru_izin')
        ->and(baris(sesiHariIni($sore)->id)->status)->toBe('terjadwal'); // di luar jam izin
});

test('jadwal yang tidak berlaku dan hari libur tidak menghasilkan sesi', function () {
    buatJadwal($this->sekolah, $this->guru['id'], ['berlaku_sampai' => '2026-12-13']);
    buatJadwal($this->sekolah, $this->guru['id'], ['berlaku_mulai' => '2026-12-15']);
    sesiHariIni($this->jadwal);
    expect(DB::table('hadir_sesi')->count())->toBe(1);

    DB::table('hadir_libur')->insert(['sekolah_id' => $this->sekolah->id, 'tanggal_mulai' => '2026-12-21', 'tanggal_selesai' => '2026-12-21', 'keterangan' => 'Libur', 'dibuat_oleh' => 1]);
    $this->travelTo(Carbon::parse('2026-12-21 08:00'));
    $this->artisan('hadir:perbarui-sesi');

    expect(DB::table('hadir_sesi')->whereDate('tanggal', '2026-12-21')->count())->toBe(0);
});

test('halaman guru, admin, dan izin bisa dibuka', function () {
    $admin = buatUser($this->sekolah, ['admin']);
    jam('07:05');

    masukSebagai($this->guru['user'])->get('/smpn1/guru/jadwal')->assertOk()->assertSee('Mulai Kelas')->assertSee('Matematika');
    masukSebagai($this->guru['user'])->get('/smpn1/guru/izin')->assertOk();
    masukSebagai($admin)->get('/smpn1/admin/sesi')->assertOk()->assertSee('Bu Sari')->assertSee('Bukakan kelas');
    masukSebagai($admin)->get('/smpn1/izin-guru')->assertOk()->assertSee('Catat Izin untuk Guru');

    $sesi = DB::table('hadir_sesi')->value('id');
    mulai($this->guru['user'], $sesi)->assertRedirect("/smpn1/guru/sesi/{$sesi}");
    masukSebagai($this->guru['user'])->get("/smpn1/guru/sesi/{$sesi}")->assertOk()->assertSee('Terlambat 5 menit');
    masukSebagai($this->guru['user'])->post("/smpn1/guru/sesi/{$sesi}/jurnal", ['jurnal' => 'Aljabar']);
    expect(baris($sesi)->jurnal)->toBe('Aljabar');
});
