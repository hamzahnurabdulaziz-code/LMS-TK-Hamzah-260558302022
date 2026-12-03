<?php

/*
|--------------------------------------------------------------------------
| Trusted Proxies
|--------------------------------------------------------------------------
|
| Dibaca otomatis oleh middleware Illuminate\Http\Middleware\TrustProxies
| melalui config('trustedproxy.proxies') pada setiap request, sehingga
| aman digunakan bersama `php artisan config:cache`.
|
| Nilai TRUSTED_PROXIES: daftar IP dipisah koma, atau '*' untuk
| mempercayai proxy pemanggil (mis. load balancer platform PaaS).
| Default: hanya loopback lokal (127.0.0.1 dan ::1).
|
*/

$rawProxies = trim((string) env('TRUSTED_PROXIES', ''));

return [
    'proxies' => match (true) {
        $rawProxies === '' => ['127.0.0.1', '::1'],
        in_array($rawProxies, ['*', '**'], true) => $rawProxies,
        default => array_values(array_filter(array_map('trim', explode(',', $rawProxies)))),
    },
];
