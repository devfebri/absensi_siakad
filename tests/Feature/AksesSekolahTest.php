<?php

use App\Models\Siakad\Siswa;
use App\Support\SekolahSaatIni;
use Illuminate\Support\Facades\Route;

test('pengguna sekolah sendiri bisa membuka beranda', function () {
    $a = buatSekolah('smpn1');

    masukSebagai(buatGuru($a, 'Bu Sari')['user'])->get('/smpn1')->assertOk()->assertSee('Bu Sari')->assertSee('Jadwal Mengajar Hari Ini');
});

test('tamu diarahkan ke login SIAKAD sekolah dengan alamat kembali', function () {
    buatSekolah('smpn1');

    $this->get('http://hadir.ruangsekolah.test/smpn1')
        ->assertRedirect('http://smpn1.ruangsekolah.test/login?redirect='.urlencode('http://hadir.ruangsekolah.test/smpn1'));
});

test('pengguna sekolah A ditolak di sekolah B', function () {
    $a = buatSekolah('smpn1');
    buatSekolah('smpn2');

    masukSebagai(buatGuru($a)['user'])->get('/smpn2')->assertForbidden()->assertSee('tidak terdaftar di sekolah ini');
});

test('sekolah tidak dikenal, sekolah nonaktif, akun nonaktif, dan bendahara ditolak', function () {
    $a = buatSekolah('smpn1');
    $b = buatSekolah('smpn2', ['status' => 'nonaktif']);

    masukSebagai(buatGuru($a)['user'])->get('/tidakada')->assertNotFound();
    masukSebagai(buatGuru($b)['user'])->get('/smpn2')->assertForbidden();
    masukSebagai(buatUser($a, ['guru'], ['aktif' => false]))->get('/smpn1')->assertForbidden();
    masukSebagai(buatUser($a, ['bendahara']))->get('/smpn1')->assertForbidden();
});

test('data sekolah lain tidak terlihat, dan tanpa konteks hasilnya kosong', function () {
    $a = buatSekolah('smpn1');
    $b = buatSekolah('smpn2');
    $siswaA = buatSiswa($a)['id'];
    $siswaB = buatSiswa($b)['id'];

    expect(Siswa::count())->toBe(0);

    SekolahSaatIni::jalankanUntuk($a, function () use ($siswaA, $siswaB) {
        expect(Siswa::pluck('id')->all())->toBe([$siswaA])->and(Siswa::find($siswaB))->toBeNull();
    });
});

test('paket tanpa modul absensi ditolak', function () {
    $a = buatSekolah('smpn1', modul: ['nilai_rapor']);

    masukSebagai(buatGuru($a)['user'])->get('/smpn1')->assertForbidden()->assertSee('tidak termasuk dalam paket');
});

test('sekolah tanpa batas tidak perlu langganan', function () {
    $a = buatSekolah('smpn1', ['tanpa_batas' => true], berakhir: 'tanpa');

    masukSebagai(buatGuru($a)['user'])->get('/smpn1')->assertOk();
});

test('mode baca-saja menolak perubahan data setelah masa tenggang', function (int $hariLewat, bool $ditolak) {
    Route::middleware(['web', 'sekolah', 'auth', 'pengguna.sekolah', 'modul.absensi'])->post('{kode}/uji-ubah', fn () => response('tersimpan'));
    $a = buatSekolah('smpn1', berakhir: today()->subDays($hariLewat)->toDateString());
    $guru = buatGuru($a)['user'];

    masukSebagai($guru)->get('/smpn1')->assertOk();
    $respons = masukSebagai($guru)->postJson('/smpn1/uji-ubah');

    $ditolak ? $respons->assertForbidden()->assertJson(['baca_saja' => true]) : $respons->assertOk();
})->with(['hari ke-7 (tenggang)' => [7, false], 'hari ke-8 (baca-saja)' => [8, true]]);

test('pembatasan peran per grup rute', function () {
    Route::middleware(['web', 'sekolah', 'auth', 'pengguna.sekolah', 'modul.absensi', 'peran:admin'])->get('{kode}/uji-admin', fn () => 'ok');
    $a = buatSekolah('smpn1');

    masukSebagai(buatUser($a, ['admin']))->get('/smpn1/uji-admin')->assertOk();
    masukSebagai(buatGuru($a)['user'])->get('/smpn1/uji-admin')->assertForbidden();
});

test('akun berperan ganda bisa pindah tampilan', function () {
    $a = buatSekolah('smpn1');
    $user = buatUser($a, ['guru', 'kepsek']);

    masukSebagai($user)->post('/smpn1/ganti-panel/guru')->assertRedirect('/smpn1')->assertSessionHas('hadir_panel', 'guru');
    masukSebagai($user)->post('/smpn1/ganti-panel/admin')->assertForbidden();
});
