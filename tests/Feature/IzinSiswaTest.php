<?php

use App\Models\Hadir\Sesi;
use App\Services\PembuatSesi;
use App\Support\SekolahSaatIni;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-12-14 06:00')); // Senin
    $this->sekolah = buatSekolah('smpn1');
    $this->wali = buatGuru($this->sekolah, 'Bu Wali', ['guru', 'wali_kelas']);
    $this->jadwal = DB::table('jadwal')->find(buatJadwal($this->sekolah, $this->wali['id']));
    DB::table('rombel')->where('id', $this->jadwal->kelas_id)->update(['wali_guru_id' => $this->wali['id']]);
    $tahun = DB::table('tahun_ajaran')->value('id');
    $this->ani = buatSiswa($this->sekolah, $this->jadwal->kelas_id, 'Ani', $tahun);
    $this->budi = buatSiswa($this->sekolah, $this->jadwal->kelas_id, 'Budi', $tahun);

    $this->ortu = buatUser($this->sekolah, ['orang_tua']);
    $ortuId = sisip('orang_tua', ['sekolah_id' => $this->sekolah->id, 'user_id' => $this->ortu->id, 'nama' => 'Bapak Ani']);
    sisip('orang_tua_siswa', ['sekolah_id' => $this->sekolah->id, 'orang_tua_id' => $ortuId, 'siswa_id' => $this->ani['id']]);
});

function isian(array $data = []): array
{
    return $data + ['jenis' => 'sakit', 'mulai' => '2026-12-14', 'selesai' => '2026-12-15', 'keterangan' => 'Demam tinggi'];
}

function putuskan($user, int $izin, string $keputusan = 'setuju')
{
    return masukSebagai($user)->from('/smpn1/izin-siswa')->post("/smpn1/izin-siswa/{$izin}/putuskan", ['keputusan' => $keputusan]);
}

function izinDiajukan(array $data = []): int
{
    masukSebagai(test()->ani['user'])->post('/smpn1/siswa/izin', isian($data));

    return DB::table('hadir_izin_siswa')->max('id');
}

function mulaiKelasIzin(): int
{
    test()->travelTo(Carbon::parse('2026-12-14 07:00'));
    $id = SekolahSaatIni::jalankanUntuk(test()->sekolah, function () {
        app(PembuatSesi::class)->untukTanggal(today());

        return Sesi::value('id');
    });
    masukSebagai(test()->wali['user'])->post("/smpn1/guru/sesi/{$id}/mulai");

    return $id;
}

test('siswa mengajukan izin dengan lampiran yang disimpan privat per sekolah', function () {
    masukSebagai($this->ani['user'])->post('/smpn1/siswa/izin', isian(['lampiran' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')]))
        ->assertSessionHasNoErrors();

    $izin = DB::table('hadir_izin_siswa')->first();
    expect($izin->siswa_id)->toBe($this->ani['id'])->and($izin->status)->toBe('diajukan')->and($izin->lampiran)->toStartWith("izin/{$this->sekolah->id}/siswa/");
    Storage::disk('local')->assertExists($izin->lampiran);
});

test('lampiran yang bukan gambar/PDF atau lebih dari 2 MB ditolak', function (string $nama, int $kb, string $mime) {
    masukSebagai($this->ani['user'])->post('/smpn1/siswa/izin', isian(['lampiran' => UploadedFile::fake()->create($nama, $kb, $mime)]))
        ->assertSessionHasErrors('lampiran');

    expect(DB::table('hadir_izin_siswa')->count())->toBe(0);
})->with([['skrip.html', 5, 'text/html'], ['besar.pdf', 2049, 'application/pdf']]);

test('orang tua hanya bisa mengajukan untuk anaknya', function () {
    masukSebagai($this->ortu)->post('/smpn1/ortu/izin', isian(['siswa_id' => $this->budi['id']]))->assertForbidden();
    masukSebagai($this->ortu)->post('/smpn1/ortu/izin', isian(['siswa_id' => $this->ani['id']]))->assertSessionHasNoErrors();

    expect(DB::table('hadir_izin_siswa')->pluck('siswa_id')->all())->toBe([$this->ani['id']]);
});

test('pengajuan yang tanggalnya bertumpuk ditolak', function () {
    izinDiajukan();
    masukSebagai($this->ani['user'])->post('/smpn1/siswa/izin', isian(['mulai' => '2026-12-15', 'selesai' => '2026-12-16']))->assertSessionHas('pesan_galat');

    expect(DB::table('hadir_izin_siswa')->count())->toBe(1);
});

test('hanya wali kelas rombel itu atau admin yang bisa memutuskan, sekali saja', function () {
    $izin = izinDiajukan();
    $waliLain = buatGuru($this->sekolah, 'Pak Lain', ['guru', 'wali_kelas'])['user'];

    putuskan($waliLain, $izin)->assertForbidden();
    putuskan($this->ani['user'], $izin)->assertForbidden();
    putuskan($this->ortu, $izin)->assertForbidden();
    putuskan(buatUser($this->sekolah, ['kepsek']), $izin)->assertForbidden();
    expect(DB::table('hadir_izin_siswa')->value('status'))->toBe('diajukan');

    putuskan($this->wali['user'], $izin);
    putuskan(buatUser($this->sekolah, ['admin']), $izin, 'tolak')->assertSessionHas('pesan_galat');
    expect(DB::table('hadir_izin_siswa')->value('status'))->toBe('disetujui');
    $this->assertDatabaseHas('hadir_log', ['aksi' => 'izin_siswa.setujui']);
});

test('wali kelas sekolah lain tidak bisa memutuskan lewat id', function () {
    $izin = izinDiajukan();
    $b = buatSekolah('smpn2');

    masukSebagai(buatUser($b, ['admin']))->post("/smpn2/izin-siswa/{$izin}/putuskan", ['keputusan' => 'setuju'])->assertNotFound();
});

test('persetujuan sebelum kelas dimulai terisi otomatis di presensi', function () {
    putuskan($this->wali['user'], izinDiajukan());

    $sesi = mulaiKelasIzin();

    expect(DB::table('hadir_siswa')->where('sesi_id', $sesi)->pluck('status', 'siswa_id')->all())->toBe([$this->ani['id'] => 'sakit']);
});

test('persetujuan setelah kelas berjalan mengisi yang belum dicek dan mengganti alpa, tetapi tidak mengganti hadir', function (?string $awal, string $akhir) {
    $izin = izinDiajukan();
    $sesi = mulaiKelasIzin();
    if ($awal) {
        masukSebagai($this->wali['user'])->postJson("/smpn1/presensi/{$sesi}/tandai", ['siswa_id' => $this->ani['id'], 'status' => $awal])->assertOk();
    }

    putuskan($this->wali['user'], $izin);

    expect(DB::table('hadir_siswa')->where('siswa_id', $this->ani['id'])->value('status'))->toBe($akhir);
})->with(['belum dicek' => [null, 'sakit'], 'alpa' => ['alpa', 'sakit'], 'hadir' => ['hadir', 'hadir']]);

test('izin ditolak tidak mengisi presensi', function () {
    putuskan($this->wali['user'], izinDiajukan(), 'tolak');
    mulaiKelasIzin();

    expect(DB::table('hadir_siswa')->count())->toBe(0);
});

test('lampiran hanya bisa dibuka lewat tautan bertanda tangan oleh yang berhak', function () {
    izinDiajukan(['lampiran' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf')]);
    $halaman = masukSebagai($this->wali['user'])->get('/smpn1/izin-siswa')->assertOk()->assertSee('Lihat surat');
    preg_match('#href="([^"]+/lampiran/siswa/\d+[^"]+)"#', $halaman->getContent(), $cocok);
    $url = html_entity_decode($cocok[1]);

    masukSebagai($this->wali['user'])->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    masukSebagai($this->ani['user'])->get($url)->assertOk();
    masukSebagai($this->ortu)->get($url)->assertOk();
    masukSebagai($this->budi['user'])->get($url)->assertForbidden();
    masukSebagai(buatGuru($this->sekolah, 'Pak Lain')['user'])->get($url)->assertForbidden();
    masukSebagai($this->wali['user'])->get(strtok($url, '?'))->assertForbidden();
});

test('halaman izin dan kartu beranda wali kelas tampil sesuai peran', function () {
    izinDiajukan();

    masukSebagai($this->wali['user'])->get('/smpn1')->assertOk()->assertSee('Pengajuan Izin')->assertSee('Demam tinggi');
    masukSebagai(buatGuru($this->sekolah, 'Pak Biasa')['user'])->get('/smpn1')->assertOk()->assertDontSee('Pengajuan Izin');
    masukSebagai($this->ani['user'])->get('/smpn1/siswa/izin')->assertOk()->assertSee('Menunggu');
    masukSebagai($this->ani['user'])->get('/smpn1')->assertOk()->assertSee('Ajukan Izin');
    masukSebagai($this->ortu)->get('/smpn1/ortu/izin')->assertOk()->assertSee('Ani')->assertDontSee('Budi');
    masukSebagai($this->ortu)->get('/smpn1/ortu/status')->assertOk()->assertSee('Demam tinggi');
});

test('lampiran izin guru hanya untuk guru itu, kepala sekolah, dan admin', function () {
    masukSebagai($this->wali['user'])->post('/smpn1/guru/izin', ['jenis' => 'dinas', 'mulai' => '2026-12-14', 'selesai' => '2026-12-14', 'alasan' => 'Pelatihan', 'lampiran' => UploadedFile::fake()->create('tugas.pdf', 10, 'application/pdf')])
        ->assertSessionHasNoErrors();
    $halaman = masukSebagai($this->wali['user'])->get('/smpn1/guru/izin')->assertSee('Lihat surat');
    preg_match('#href="([^"]+/lampiran/guru/\d+[^"]+)"#', $halaman->getContent(), $cocok);
    $url = html_entity_decode($cocok[1]);

    masukSebagai(buatUser($this->sekolah, ['kepsek']))->get($url)->assertOk();
    masukSebagai(buatGuru($this->sekolah, 'Pak Lain')['user'])->get($url)->assertForbidden();
});
