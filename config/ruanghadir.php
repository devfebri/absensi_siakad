<?php

return [
    // Domain induk sekolah, untuk membuat alamat login/logout SIAKAD: {subdomain}.{domain}.
    'domain_utama' => env('SIAKAD_DOMAIN_UTAMA', 'ruangsekolah.test'),

    // IP proxy/load balancer tepercaya (dipisah koma), agar IP asli pengguna terbaca. Kosong = tanpa proxy.
    'proxy_tepercaya' => env('TRUSTED_PROXIES'),
];
