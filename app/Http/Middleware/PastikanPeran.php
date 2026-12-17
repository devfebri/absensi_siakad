<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Contoh pemakaian: ->middleware('peran:guru,wali_kelas'). */
class PastikanPeran
{
    public function handle(Request $request, Closure $next, string ...$peran)
    {
        abort_unless($request->user()->punyaPeran(...$peran), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}
