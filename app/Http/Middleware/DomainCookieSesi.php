<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sama dengan middleware DomainCookieSesi milik SIAKAD: domain cookie ditentukan per request
 * (".{domain_utama}" pada domain utama dan subdomainnya) agar session dipakai bersama.
 * Nilai SESSION_DOMAIN di .env sengaja diabaikan.
 */
class DomainCookieSesi
{
    public function handle(Request $request, Closure $next): Response
    {
        $domain = self::untukHost($request->getHost());
        config(['session.domain' => $domain]);
        app('cookie')->setDefaultPathAndDomain(config('session.path'), $domain, config('session.secure'), config('session.same_site'));

        return $next($request);
    }

    public static function untukHost(string $host): ?string
    {
        $utama = trim(strtolower((string) config('ruanghadir.domain_utama')), '. ');

        if ($utama === '' || ! str_contains($utama, '.') || filter_var($utama, FILTER_VALIDATE_IP)) {
            return null;
        }

        $host = strtolower($host);

        return $host === $utama || str_ends_with($host, '.'.$utama) ? '.'.$utama : null;
    }
}
