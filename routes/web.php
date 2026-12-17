<?php

use App\Http\Controllers\Admin\KunciController;
use App\Http\Controllers\Admin\LiburController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\QrController;
use App\Http\Controllers\Admin\SesiController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\Guru\KelasController;
use App\Http\Controllers\IzinGuruController;
use App\Http\Controllers\IzinSiswaController;
use App\Http\Controllers\LampiranController;
use App\Http\Controllers\PantauanController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SiswaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pilih-sekolah');

// Urutan middleware wajib: sekolah, login, pengguna milik sekolah, paket langganan, lalu peran per grup.
// Semua rute yang mengubah data harus berada di grup ini agar terkena pengecekan baca-saja.
Route::prefix('{kode}')
    ->where(['kode' => '[a-z0-9-]+'])
    ->middleware(['sekolah', 'auth', 'pengguna.sekolah', 'modul.absensi'])
    ->group(function () {
        Route::get('/', [BerandaController::class, 'index'])->name('beranda');
        Route::post('/ganti-panel/{panel}', [BerandaController::class, 'gantiPanel'])->name('panel.ganti');

        Route::middleware('peran:guru,wali_kelas')->prefix('guru')->group(function () {
            Route::get('/jadwal', [KelasController::class, 'jadwal'])->name('guru.jadwal');
            Route::get('/qr/{token}', [KelasController::class, 'qr'])->name('guru.qr');
            Route::get('/sesi/{sesi}', [PresensiController::class, 'guru'])->whereNumber('sesi')->name('guru.sesi');
            Route::post('/sesi/{sesi}/mulai', [KelasController::class, 'mulai'])->whereNumber('sesi')->name('guru.sesi.mulai');
            Route::post('/sesi/{sesi}/jurnal', [KelasController::class, 'jurnal'])->whereNumber('sesi')->name('guru.sesi.jurnal');
            Route::get('/izin', [IzinGuruController::class, 'saya'])->name('guru.izin');
            Route::post('/izin', [IzinGuruController::class, 'ajukan'])->name('guru.izin.ajukan');
        });

        // Penyimpanan otomatis presensi (guru pengajar atau admin).
        Route::middleware(['peran:guru,wali_kelas,admin', 'throttle:presensi'])->prefix('presensi/{sesi}')->whereNumber('sesi')->group(function () {
            Route::post('/tandai', [PresensiController::class, 'tandai'])->name('presensi.tandai');
            Route::post('/semua-hadir', [PresensiController::class, 'semuaHadir'])->name('presensi.semua-hadir');
            Route::post('/pakaian', [PresensiController::class, 'pakaian'])->name('presensi.pakaian');
        });

        Route::middleware('peran:kepsek,admin')->group(function () {
            Route::get('/pantauan', [PantauanController::class, 'index'])->name('pantauan');
            Route::get('/pantauan/{sesi}', [PantauanController::class, 'sesi'])->whereNumber('sesi')->name('pantauan.sesi');
            Route::get('/rekap/guru', [RekapController::class, 'guru'])->name('rekap.guru');
            Route::get('/rekap/siswa', [RekapController::class, 'siswa'])->name('rekap.siswa');
            Route::get('/rekap/pakaian', [RekapController::class, 'pakaian'])->name('rekap.pakaian');
        });

        Route::middleware('peran:guru,wali_kelas')->prefix('guru')->group(function () {
            Route::get('/siswa', [RekapController::class, 'siswa'])->name('guru.siswa');
            Route::get('/rekap', [RekapController::class, 'siswa'])->name('guru.rekap');
            Route::get('/pakaian', [RekapController::class, 'pakaian'])->name('guru.pakaian');
        });

        Route::middleware('peran:siswa')->prefix('siswa')->group(function () {
            Route::get('/riwayat', [SiswaController::class, 'riwayat'])->name('siswa.riwayat');
            Route::get('/pakaian', [SiswaController::class, 'pakaian'])->name('siswa.pakaian');
            Route::get('/izin', [IzinSiswaController::class, 'siswa'])->name('siswa.izin');
            Route::post('/izin', [IzinSiswaController::class, 'siswaAjukan'])->name('siswa.izin.ajukan');
        });

        Route::middleware('peran:orang_tua')->prefix('ortu')->group(function () {
            Route::get('/izin', [IzinSiswaController::class, 'ortu'])->name('ortu.izin');
            Route::post('/izin', [IzinSiswaController::class, 'ortuAjukan'])->name('ortu.izin.ajukan');
            Route::get('/status', [IzinSiswaController::class, 'ortuStatus'])->name('ortu.status');
        });

        Route::middleware('peran:guru,wali_kelas,admin')->prefix('izin-siswa')->group(function () {
            Route::get('/', [IzinSiswaController::class, 'daftarPersetujuan'])->name('wali.izin');
            Route::post('/{izin}/putuskan', [IzinSiswaController::class, 'putuskan'])->whereNumber('izin')->name('wali.izin.putuskan');
        });

        Route::get('/lampiran/{jenis}/{id}', LampiranController::class)
            ->whereIn('jenis', ['siswa', 'guru'])->whereNumber('id')->middleware('signed')->name('lampiran');

        Route::middleware('peran:kepsek,admin')->prefix('izin-guru')->group(function () {
            Route::get('/', [IzinGuruController::class, 'index'])->name('izin-guru');
            Route::post('/', [IzinGuruController::class, 'ajukanUntuk'])->middleware('peran:admin')->name('izin-guru.ajukan');
            Route::post('/{izin}/putuskan', [IzinGuruController::class, 'putuskan'])->whereNumber('izin')->name('izin-guru.putuskan');
        });

        Route::middleware('peran:admin')->prefix('admin')->group(function () {
            Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('admin.pengaturan');
            Route::post('/pengaturan', [PengaturanController::class, 'simpan'])->name('admin.pengaturan.simpan');
            Route::get('/libur', [LiburController::class, 'index'])->name('admin.libur');
            Route::post('/libur', [LiburController::class, 'simpan'])->name('admin.libur.simpan');
            Route::post('/libur/{libur}/hapus', [LiburController::class, 'hapus'])->whereNumber('libur')->name('admin.libur.hapus');
            Route::get('/qr', [QrController::class, 'index'])->name('admin.qr');
            Route::get('/qr/cetak', [QrController::class, 'cetak'])->name('admin.qr.cetak');
            Route::post('/qr/{rombel}/ganti', [QrController::class, 'ganti'])->whereNumber('rombel')->name('admin.qr.ganti');
        });

        Route::middleware('peran:admin')->prefix('admin/kunci')->group(function () {
            Route::get('/', [KunciController::class, 'index'])->name('admin.kunci');
            Route::post('/', [KunciController::class, 'simpan'])->name('admin.kunci.simpan');
        });

        Route::middleware('peran:admin')->prefix('admin/sesi')->group(function () {
            Route::get('/', [SesiController::class, 'index'])->name('admin.sesi');
            Route::get('/{sesi}', [PresensiController::class, 'admin'])->whereNumber('sesi')->name('admin.sesi.presensi');
            Route::post('/{sesi}/bukakan', [SesiController::class, 'bukakan'])->whereNumber('sesi')->name('admin.sesi.bukakan');
            Route::post('/{sesi}/pengganti', [SesiController::class, 'pengganti'])->whereNumber('sesi')->name('admin.sesi.pengganti');
            Route::post('/{sesi}/kunci', [KunciController::class, 'sesi'])->whereNumber('sesi')->name('admin.sesi.kunci');
            Route::post('/{sesi}/libur', [SesiController::class, 'libur'])->whereNumber('sesi')->name('admin.sesi.libur');
        });
    });
