<?php

use App\Jobs\SinkronAbsensi;
use App\Models\Hadir\Sesi;
use App\Services\PembuatSesi;
use App\Services\SinkronAbsensiHarian;
use App\Support\SekolahSaatIni;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-14 06:00')); // Senin
    $this->sekolah = buatSekolah('smpn1');
    $this->guru = buatGuru($this->sekolah, 'Bu Sari');
    $this->admin = buatUser($this->sekolah, ['admin']);
    $this->pagi = DB::table('jadwal')->find(buatJadwal($this->sekolah, $this->guru['id'])); // 07:00-08:20
    $this->rombel = $this->pagi->kelas_id;
    $this->siang = buatJadwal($this->sekolah, $this->guru['id'], ['kelas_id' => $this->rombel, 'jam_mulai' => '09:00', 'jam_selesai' => '10:00']);
    $tahun = DB::table('tahun_ajaran')->value('id');
    [$this->ani, $this->budi, $this->cici] = array_map(fn ($n) => buatSiswa($this->sekolah, $this->rombel, $n, $tahun)['id'], ['Ani', 'Budi', 'Cici']);
});

function kelas(int $jadwalId, string $jamMulai): int
{
    test()->travelTo(Carbon::parse('2026-12-14 '.$jamMulai));
    $id = SekolahSaatIni::jalankanUntuk(test()->sekolah, function () use ($jadwalId) {
        app(PembuatSesi::class)->untukTanggal(today());

        return Sesi::where('jadwal_id', $jadwalId)->value('id');
    });
    masukSebagai(test()->guru['user'])->post("/smpn1/guru/sesi/{$id}/mulai");

    return $id;
}

function ketuk(int $sesi, int $siswa, string $status, $user = null)
{
    return masukSebagai($user ?? test()->guru['user'])->postJson("/smpn1/presensi/{$sesi}/tandai", ['siswa_id' => $siswa, 'status' => $status]);
}

function sinkron(): void
{
    app(SinkronAbsensiHarian::class)->untuk(test()->sekolah, Carbon::parse('2026-12-14'), test()->rombel);
}

function rekap(): array
{
    return DB::table('absensi')->orderBy('siswa_id')->pluck('status', 'siswa_id')->all();
}

test('rekap harian mengikuti aturan hadir, izin/sakit, lalu alpa setelah jam terakhir', function () {
    Queue::fake();
    $satu = kelas($this->pagi->id, '07:00');
    ketuk($satu, $this->ani, 'alpa');
    ketuk($satu, $this->budi, 'sakit');
    ketuk($satu, $this->cici, 'alpa');
    sinkron();

    // alpa ditahan selama masih ada jam berikutnya
    expect(rekap())->toBe([$this->budi => 'sakit']);

    $dua = kelas($this->siang, '09:00');
    ketuk($dua, $this->ani, 'terlambat');
    ketuk($dua, $this->budi, 'alpa');
    sinkron();
    expect(rekap())->toBe([$this->ani => 'hadir', $this->budi => 'sakit']);

    $this->travelTo(Carbon::parse('2026-12-14 10:01'));
    sinkron();
    expect(rekap())->toBe([$this->ani => 'hadir', $this->budi => 'sakit', $this->cici => 'alpa']);

    $ani = DB::table('absensi')->where('siswa_id', $this->ani)->first();
    expect($ani)->keterangan->toBe('Hadir 1 dari 2 jam')->sumber->toBe('ruang_hadir')->kelas_id->toBe($this->rombel)
        ->sekolah_id->toBe($this->sekolah->id)->dicatat_oleh->toBeNull()->notifikasi_wa_at->toBeNull()
        ->and($ani->semester_id)->toBe(DB::table('semester')->value('id'));
});

test('siswa yang belum dicek tidak dikirim ke absensi', function () {
    ketuk(kelas($this->pagi->id, '07:00'), $this->ani, 'hadir');
    $this->travelTo(Carbon::parse('2026-12-14 12:00'));
    sinkron();

    expect(rekap())->toBe([$this->ani => 'hadir']);
});

test('sinkron idempoten dan memperbarui barisnya sendiri', function () {
    Queue::fake();
    $sesi = kelas($this->pagi->id, '07:00');
    ketuk($sesi, $this->ani, 'hadir');
    sinkron();
    $awal = DB::table('absensi')->first();
    DB::table('absensi')->update(['notifikasi_wa_at' => '2026-12-14 07:05:00']);

    $this->travelTo(Carbon::parse('2026-12-14 11:00'));
    sinkron();
    expect(DB::table('absensi')->count())->toBe(1)->and(DB::table('absensi')->value('updated_at'))->toBe($awal->updated_at);

    ketuk($sesi, $this->ani, 'izin');
    sinkron();
    expect(DB::table('absensi')->first())->status->toBe('izin')->notifikasi_wa_at->toBe('2026-12-14 07:05:00');
});

test('baris manual tidak pernah ditimpa', function () {
    DB::table('absensi')->insert(['sekolah_id' => $this->sekolah->id, 'siswa_id' => $this->ani, 'kelas_id' => $this->rombel, 'tanggal' => '2026-12-14', 'status' => 'izin', 'keterangan' => 'Ditulis wali', 'sumber' => 'manual']);

    ketuk(kelas($this->pagi->id, '07:00'), $this->ani, 'hadir');
    $this->artisan('hadir:sinkron-absensi')->assertSuccessful();

    expect(DB::table('absensi')->count())->toBe(1)
        ->and(DB::table('absensi')->first())->status->toBe('izin')->sumber->toBe('manual')->keterangan->toBe('Ditulis wali');
});

test('banyak ketukan dalam waktu singkat menghasilkan satu job sinkron yang ditunda', function () {
    $sesi = kelas($this->pagi->id, '07:00');
    Queue::fake();

    foreach ([$this->ani, $this->budi, $this->cici] as $siswa) {
        ketuk($sesi, $siswa, 'hadir')->assertOk();
    }

    Queue::assertPushed(SinkronAbsensi::class, 1);
    Queue::assertPushed(SinkronAbsensi::class, fn ($job) => $job->rombelId === $this->rombel && $job->delay !== null);
});

test('scheduler menulis alpa setelah jam terakhir', function () {
    Queue::fake();
    ketuk(kelas($this->pagi->id, '07:00'), $this->cici, 'alpa');
    $this->artisan('hadir:sinkron-absensi');
    expect(rekap())->toBe([]);

    $this->travelTo(Carbon::parse('2026-12-14 10:10'));
    $this->artisan('hadir:sinkron-absensi');
    $this->artisan('hadir:sinkron-absensi');
    expect(rekap())->toBe([$this->cici => 'alpa']);
});

test('kunci sampai tanggal memberi peringatan, mengunci guru, dan admin tetap bisa koreksi', function () {
    $sesi = kelas($this->pagi->id, '07:00');
    $this->travelTo(Carbon::parse('2026-12-14 12:00'));

    masukSebagai($this->admin)->get('/smpn1/admin/kunci?sampai=2026-12-14')->assertOk()->assertSee('1 sesi belum diisi');
    masukSebagai($this->admin)->post('/smpn1/admin/kunci', ['sampai' => '2026-12-14'])->assertSessionHasNoErrors();

    ketuk($sesi, $this->ani, 'hadir')->assertStatus(422);
    masukSebagai($this->guru['user'])->post("/smpn1/guru/sesi/{$sesi}/jurnal", ['jurnal' => 'x'])->assertForbidden();
    ketuk($sesi, $this->ani, 'hadir', $this->admin)->assertOk();
    $this->assertDatabaseHas('hadir_log', ['aksi' => 'presensi.koreksi', 'sesi_id' => $sesi]);
    expect(rekap())->toBe([$this->ani => 'hadir']); // koreksi admin ikut tersinkron
});

test('memundurkan atau menghapus kunci tanggal wajib beralasan', function () {
    $this->travelTo(Carbon::parse('2026-12-14 12:00'));
    masukSebagai($this->admin)->post('/smpn1/admin/kunci', ['sampai' => '2026-12-14']);

    masukSebagai($this->admin)->post('/smpn1/admin/kunci', ['sampai' => '2026-12-10'])->assertSessionHas('pesan_galat');
    masukSebagai($this->admin)->post('/smpn1/admin/kunci', ['sampai' => ''])->assertSessionHas('pesan_galat');
    expect(substr(DB::table('hadir_kunci')->value('kunci_sampai'), 0, 10))->toBe('2026-12-14');

    masukSebagai($this->admin)->post('/smpn1/admin/kunci', ['sampai' => '', 'alasan' => 'Revisi rapor']);
    expect(DB::table('hadir_kunci')->value('kunci_sampai'))->toBeNull();
    $this->assertDatabaseHas('hadir_log', ['aksi' => 'kunci.buka_tanggal', 'alasan' => 'Revisi rapor']);
    masukSebagai($this->admin)->get('/smpn1/admin/kunci')->assertOk()->assertSee('Revisi rapor');
});

test('kunci per sesi: hanya admin, membuka wajib alasan', function () {
    $sesi = kelas($this->pagi->id, '07:00');

    masukSebagai($this->guru['user'])->post("/smpn1/admin/sesi/{$sesi}/kunci", ['aksi' => 'kunci'])->assertForbidden();
    masukSebagai($this->admin)->post("/smpn1/admin/sesi/{$sesi}/kunci", ['aksi' => 'kunci']);
    ketuk($sesi, $this->ani, 'hadir')->assertStatus(422);
    masukSebagai($this->admin)->get("/smpn1/admin/sesi/{$sesi}")->assertOk()->assertSee('Buka kunci');

    masukSebagai($this->admin)->post("/smpn1/admin/sesi/{$sesi}/kunci", ['aksi' => 'buka'])->assertSessionHas('pesan_galat');
    masukSebagai($this->admin)->post("/smpn1/admin/sesi/{$sesi}/kunci", ['aksi' => 'buka', 'alasan' => 'Salah input']);
    ketuk($sesi, $this->ani, 'hadir')->assertOk();
});

test('debounce juga bekerja dengan antrean dan kunci cache database, lalu worker menulis rekap', function () {
    $sesi = kelas($this->pagi->id, '07:00');
    config(['queue.default' => 'database', 'cache.default' => 'database']);

    foreach ([$this->ani, $this->budi, $this->cici] as $siswa) {
        ketuk($sesi, $siswa, 'hadir')->assertOk();
    }
    expect(DB::table('hadir_jobs')->count())->toBe(1)->and(rekap())->toBe([]);

    $this->travelTo(Carbon::parse('2026-12-14 07:02'));
    $this->artisan('queue:work', ['--once' => true]);
    expect(DB::table('hadir_jobs')->count())->toBe(0)->and(DB::table('hadir_failed_jobs')->count())->toBe(0)->and(rekap())->toHaveCount(3);

    // kunci unik sudah dilepas: ketukan berikutnya dijadwalkan lagi
    ketuk($sesi, $this->ani, 'terlambat');
    expect(DB::table('hadir_jobs')->count())->toBe(1);
});
