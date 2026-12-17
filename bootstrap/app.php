<?php

use App\Exceptions\AturanDilanggar;
use App\Http\Middleware\CekModulAbsensi;
use App\Http\Middleware\DomainCookieSesi;
use App\Http\Middleware\PastikanPenggunaSekolah;
use App\Http\Middleware\PastikanPeran;
use App\Http\Middleware\ResolveSekolah;
use App\Support\AlamatSiakad;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global, berjalan sebelum StartSession membuat cookie.
        $middleware->append(DomainCookieSesi::class);

        $middleware->alias([
            'sekolah' => ResolveSekolah::class,
            'pengguna.sekolah' => PastikanPenggunaSekolah::class,
            'modul.absensi' => CekModulAbsensi::class,
            'peran' => PastikanPeran::class,
        ]);

        // Konteks sekolah harus terpasang sebelum auth (alamat login) dan route model binding.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: ResolveSekolah::class);

        $middleware->redirectGuestsTo(fn (Request $request) => AlamatSiakad::login($request->attributes->get('sekolah'), $request->fullUrl()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());
        $exceptions->dontReport(AturanDilanggar::class);
        $exceptions->render(fn (AturanDilanggar $e, Request $request) => $request->expectsJson()
            ? response()->json(['message' => $e->getMessage()], 422)
            : back()->withInput()->with('pesan_galat', $e->getMessage()));
    })->create();
