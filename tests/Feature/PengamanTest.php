<?php

use App\Models\Siakad\Sekolah;
use App\Models\Siakad\Siswa;
use App\Providers\AppServiceProvider;
use App\Support\SekolahSaatIni;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

test('model induk hanya bisa dibaca', function () {
    $a = buatSekolah('smpn1');
    buatSiswa($a);
    $user = buatGuru($a)['user'];
    SekolahSaatIni::set($a);
    $siswa = Siswa::firstOrFail();

    expect(fn () => $siswa->save())->toThrow(LogicException::class)
        ->and(fn () => $siswa->delete())->toThrow(LogicException::class)
        ->and(fn () => Siswa::query()->update(['status' => 'lulus']))->toThrow(LogicException::class)
        ->and(fn () => Siswa::query()->delete())->toThrow(LogicException::class)
        ->and(fn () => Siswa::forceCreate(['nama_siswa' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => Sekolah::query()->insert(['nama' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $user->forceFill(['name' => 'x'])->save())->toThrow(LogicException::class);
});

test('perintah penghapus database ditolak di luar testing', function (string $perintah) {
    $this->app->detectEnvironment(fn () => 'production');
    (new AppServiceProvider($this->app))->boot();

    try {
        expect(Artisan::call($perintah, ['--force' => true]))->not->toBe(0)
            ->and(DB::table('peran')->count())->toBe(8);
    } finally {
        DB::prohibitDestructiveCommands(false);
    }
})->with(['migrate:fresh', 'migrate:refresh', 'migrate:reset', 'db:wipe']);
