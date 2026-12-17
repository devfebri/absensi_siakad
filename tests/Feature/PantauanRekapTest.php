<?php

use App\Models\Hadir\Sesi;
use App\Services\PembuatSesi;
use App\Services\Rekap;
use App\Support\Ekspor;
use App\Support\SekolahSaatIni;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Reader\XLSX\Reader;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-14 06:00')); // Senin
    $this->sekolah = buatSekolah('smpn1');
    $this->guru = buatGuru($this->sekolah, 'Bu Sari', ['guru', 'wali_kelas']);
    $this->lain = buatGuru($this->sekolah, 'Pak Budi');
    $this->kepsek = buatUser($this->sekolah, ['kepsek']);
    $this->pagi = DB::table('jadwal')->find(buatJadwal($this->sekolah, $this->guru['id'], ['jam_ke_mulai' => 1, 'jam_ke_selesai' => 2]));
    $this->rombel = $this->pagi->kelas_id;
    DB::table('rombel')->where('id', $this->rombel)->update(['wali_guru_id' => $this->guru['id']]);
    $this->siang = buatJadwal($this->sekolah, $this->guru['id'], ['kelas_id' => $this->rombel, 'jam_mulai' => '09:00', 'jam_selesai' => '10:00']);
    $tahun = DB::table('tahun_ajaran')->value('id');
    $this->ani = buatSiswa($this->sekolah, $this->rombel, 'Ani', $tahun);
    $this->budi = buatSiswa($this->sekolah, $this->rombel, 'Budi', $tahun);
});

/** Pagi: Bu Sari terlambat 10 menit, Ani hadir (dasi kurang), Budi alpa. Siang: kosong. */
function hariContoh(): int
{
    test()->travelTo(Carbon::parse('2026-12-14 07:10'));
    DB::table('hadir_pengaturan')->insert(['sekolah_id' => test()->sekolah->id, 'pakaian_aktif' => true, 'batas_alpa' => 1]);
    $id = SekolahSaatIni::jalankanUntuk(test()->sekolah, function () {
        app(PembuatSesi::class)->untukTanggal(today());

        return Sesi::where('jadwal_id', test()->pagi->id)->value('id');
    });
    $guru = test()->guru['user'];
    masukSebagai($guru)->post("/smpn1/guru/sesi/{$id}/mulai");
    masukSebagai($guru)->postJson("/smpn1/presensi/{$id}/tandai", ['siswa_id' => test()->ani['id'], 'status' => 'hadir']);
    masukSebagai($guru)->postJson("/smpn1/presensi/{$id}/tandai", ['siswa_id' => test()->budi['id'], 'status' => 'alpa']);
    masukSebagai($guru)->postJson("/smpn1/presensi/{$id}/pakaian", ['siswa_id' => test()->ani['id'], 'item' => 'dasi', 'tidak_lengkap' => true]);
    test()->travelTo(Carbon::parse('2026-12-14 11:00'));
    // seperti yang dilakukan scheduler: sesi yang lewat tanpa dimulai menjadi kosong
    SekolahSaatIni::jalankanUntuk(test()->sekolah, fn () => app(PembuatSesi::class)->untukTanggal(today()));

    return $id;
}

function rekapSekolah(Closure $aksi): mixed
{
    return SekolahSaatIni::jalankanUntuk(test()->sekolah, fn () => $aksi(app(Rekap::class), today()->startOfMonth(), today()));
}

test('pantauan menampilkan status, jumlah hadir, dan ringkasan', function () {
    $sesi = hariContoh();

    masukSebagai($this->kepsek)->get('/smpn1/pantauan')->assertOk()
        ->assertSee('Bu Sari')->assertSee('Terlambat 10 menit')->assertSee('Kosong')->assertSee('1/2')->assertSee('50%')
        ->assertViewHas('ringkasan', fn ($r) => $r['Sesi hari ini'] === 2 && $r['Sudah mulai'] === 1 && $r['Kosong'] === 1 && $r['Terlambat'] === 1);
    masukSebagai($this->kepsek)->get('/smpn1/pantauan', ['X-Segarkan' => '1'])->assertOk()->assertDontSee('<aside', false)->assertSee('Bu Sari');
    masukSebagai($this->kepsek)->get("/smpn1/pantauan/{$sesi}")->assertOk()->assertSee('Ani')->assertSee('Tidak lengkap: Dasi')->assertSee('Alpa');
});

test('pantauan dan rekap tertutup untuk guru dan siswa, dan sekolah lain tidak bisa melihat sesi', function () {
    $sesi = hariContoh();
    foreach ([$this->lain['user'], $this->ani['user']] as $user) {
        masukSebagai($user)->get('/smpn1/pantauan')->assertForbidden();
        masukSebagai($user)->get('/smpn1/rekap/guru')->assertForbidden();
    }

    $b = buatSekolah('smpn2');
    masukSebagai(buatUser($b, ['kepsek']))->get("/smpn2/pantauan/{$sesi}")->assertNotFound();
});

test('pantauan memakai jumlah query tetap', function () {
    hariContoh();
    $hitung = function () {
        DB::enableQueryLog();
        DB::flushQueryLog();
        masukSebagai($this->kepsek->fresh())->get('/smpn1/pantauan')->assertOk();

        return count(DB::getQueryLog());
    };
    // sudah ada satu sesi mendatang, agar data awal dan akhir sejenis
    buatJadwal($this->sekolah, $this->lain['id'], ['jam_mulai' => '12:00', 'jam_selesai' => '13:00']);
    $hitung();
    $awal = $hitung();
    foreach (['09:30', '11:30', '13:00'] as $jam) {
        buatJadwal($this->sekolah, $this->lain['id'], ['jam_mulai' => $jam, 'jam_selesai' => '14:00']);
    }
    $hitung(); // sesi baru dibuat sekali

    expect($hitung())->toBe($awal);
});

test('rekap guru menghitung JP, terlambat, kosong, dan menggantikan', function () {
    hariContoh();

    $daftar = rekapSekolah(fn ($r, $dari, $sampai) => $r->guru($dari, $sampai))->keyBy('nama');

    expect($daftar['Bu Sari'])->toMatchArray(['terjadwal' => 3, 'mengajar' => 2, 'terlambat' => 1, 'menit' => 10, 'kosong' => 1, 'izin' => 0, 'menggantikan' => 0, 'belum_diisi' => 0, 'persen' => 66.7]);

    DB::table('hadir_sesi')->where('jadwal_id', $this->siang)->update(['status' => 'dimulai', 'guru_pengajar_id' => $this->lain['id']]);
    $daftar = rekapSekolah(fn ($r, $dari, $sampai) => $r->guru($dari, $sampai))->keyBy('nama');
    expect($daftar['Pak Budi'])->toMatchArray(['terjadwal' => 0, 'mengajar' => 1, 'menggantikan' => 1, 'belum_diisi' => 1, 'persen' => null]);
});

test('rekap siswa dan pakaian', function () {
    hariContoh();

    $siswa = rekapSekolah(fn ($r, $dari, $sampai) => $r->siswa($dari, $sampai, [$this->rombel]))->keyBy('nama');
    expect($siswa['Ani'])->toMatchArray(['hadir' => 1, 'alpa' => 0, 'persen' => 100.0, 'perhatian' => false])
        ->and($siswa['Budi'])->toMatchArray(['hadir' => 0, 'alpa' => 1, 'persen' => 0.0, 'perhatian' => true]);

    $pakaian = rekapSekolah(fn ($r, $dari, $sampai) => $r->pakaian($dari, $sampai));
    expect($pakaian->all())->toHaveCount(1)->and($pakaian[0])->toMatchArray(['nama' => 'Ani', 'kali' => 1, 'item' => 'Dasi (1)']);
});

test('guru hanya melihat rombel yang diajar; rekap pakaian hanya untuk wali kelas', function () {
    hariContoh();
    $guru = $this->guru['user'];

    masukSebagai($guru)->get('/smpn1/guru/siswa')->assertOk()->assertSee('Siswa Kelas')->assertSee('Budi');
    masukSebagai($guru)->get('/smpn1/guru/rekap')->assertOk()->assertSee('Perlu Perhatian');
    masukSebagai($guru)->get('/smpn1/guru/pakaian')->assertOk()->assertSee('Dasi');

    masukSebagai($this->lain['user'])->get('/smpn1/guru/rekap')->assertOk()->assertViewHas('daftar', fn ($daftar) => $daftar->isEmpty());
    masukSebagai($this->lain['user'])->get("/smpn1/guru/rekap?rombel={$this->rombel}")->assertForbidden();
    masukSebagai($this->lain['user'])->get('/smpn1/guru/pakaian')->assertForbidden();
});

test('ekspor Excel dan PDF untuk ketiga rekap', function (string $halaman, string $isi) {
    hariContoh();

    $excel = masukSebagai($this->kepsek)->get("/smpn1/rekap/{$halaman}?ekspor=xlsx")->assertOk()->assertDownload();
    $berkas = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
    file_put_contents($berkas, $excel->streamedContent());
    $pembaca = new Reader;
    $pembaca->open($berkas);
    $teks = [];
    foreach ($pembaca->getSheetIterator() as $lembar) {
        foreach ($lembar->getRowIterator() as $baris) {
            $teks = array_merge($teks, $baris->toArray());
        }
    }
    $pembaca->close();
    unlink($berkas);
    expect($teks)->toContain($isi);

    $pdf = masukSebagai($this->kepsek)->get("/smpn1/rekap/{$halaman}?ekspor=pdf")->assertOk()->assertDownload();
    expect($pdf->getContent())->toStartWith('%PDF');
})->with([['guru', 'Bu Sari'], ['siswa', 'Budi'], ['pakaian', 'Ani']]);

test('nama yang diawali tanda sama dengan tidak menjadi rumus Excel', function () {
    expect(Ekspor::baris(['=HYPERLINK("x")'])->cells[0])->toBeInstanceOf(StringCell::class);
});

test('rincian rekap guru dan halaman siswa hanya menampilkan data sendiri', function () {
    hariContoh();

    masukSebagai($this->kepsek)->get("/smpn1/rekap/guru?guru={$this->guru['id']}")->assertOk()->assertSee('Sesi Bu Sari');
    masukSebagai($this->ani['user'])->get('/smpn1/siswa/riwayat')->assertOk()->assertSee('Matematika')->assertSee('100%')->assertDontSee('Alpa</span>', false);
    masukSebagai($this->ani['user'])->get('/smpn1/siswa/pakaian')->assertOk()->assertSee('Dasi');
    masukSebagai($this->budi['user'])->get('/smpn1/siswa/pakaian')->assertOk()->assertDontSee('Dasi');
});
