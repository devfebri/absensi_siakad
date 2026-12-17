<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const DATABASE_TEST = 'ruanghadir_test';

    public function boot(): void
    {
        // Database dipakai bersama SIAKAD: migrate:fresh, db:wipe, dan sejenisnya akan menghapus seluruh datanya.
        DB::prohibitDestructiveCommands(! $this->app->environment('testing'));

        if ($proxy = config('ruanghadir.proxy_tepercaya')) {
            TrustProxies::at($proxy);
        }

        // Penyimpanan per ketukan: cukup longgar untuk satu kelas penuh, tetapi membatasi penyalahgunaan.
        RateLimiter::for('presensi', fn (Request $request) => Limit::perMinute(240)->by($request->user()?->id ?? $request->ip()));

        // Tiruan tabel SIAKAD, hanya untuk database test.
        if ($this->app->environment('testing') && config('database.connections.mysql.database') === self::DATABASE_TEST) {
            $this->loadMigrationsFrom(base_path('tests/database/siakad'));
        }
    }
}
